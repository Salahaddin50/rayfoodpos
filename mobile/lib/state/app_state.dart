import 'dart:convert';
import 'dart:math';

import 'package:flutter/foundation.dart';
import 'package:shared_preferences/shared_preferences.dart';

import '../api/api_client.dart';
import '../l10n/strings.dart';
import '../models/cart_line.dart';
import '../notifications/local_notification_store.dart';
import '../push/customer_push.dart';

class AppState extends ChangeNotifier {
  AppState();

  final ApiClient api = ApiClient();
  S strings = S('az');

  bool booting = true;
  String? bootError;
  Map<String, dynamic> setting = {};
  List<Map<String, dynamic>> branches = [];
  List<Map<String, dynamic>> categories = [];
  List<Map<String, dynamic>> items = [];
  List<Map<String, dynamic>> languages = [];
  Map<String, dynamic>? session;
  Map<String, dynamic>? table;
  int? branchId;
  String orderMode = 'online';
  bool guestCheckout = false;
  final List<CartLine> cart = [];
  String search = '';
  int? categoryId;
  int? itemType;
  bool gridDesign = false;
  int unreadNotifications = 0;
  List<Map<String, dynamic>> notifications = [];
  int notificationOpenNonce = 0;
  int? lastOrderId;

  String get language => strings.code;
  String? get languageImage {
    for (final row in languages) {
      if (row['code']?.toString() == language) return row['image']?.toString();
    }
    return null;
  }
  bool get signedIn => session != null && (session!['token'] as String?)?.isNotEmpty == true;
  bool get pushNeedsEnable =>
      (signedIn || !kIsWeb) && CustomerPush.instance.needsEnable;
  String get whatsapp => session?['whatsapp']?.toString() ?? '';
  String get currency => setting['site_default_currency_symbol']?.toString() ?? '₼';
  double get subtotal => cart.fold(0, (sum, line) => sum + line.total);
  int get cartCount => cart.fold(0, (sum, line) => sum + line.quantity);

  Map<String, dynamic>? get currentBranch {
    for (final branch in branches) {
      if (asInt(branch['id']) == branchId) return branch;
    }
    return null;
  }

  List<Map<String, dynamic>> get visibleItems {
    final query = search.trim().toLowerCase();
    final filtered = items.where((item) {
      final status = asInt(item['effective_status'] ?? item['status']);
      if (status != 5) return false;
      if (categoryId != null && categoryId != 0 && asInt(item['item_category_id']) != categoryId) return false;
      if (itemType != null && asInt(item['item_type']) != itemType) return false;
      if (query.isEmpty) return true;
      final name = item['name']?.toString().toLowerCase() ?? '';
      final description = item['description']?.toString().toLowerCase() ?? '';
      return name.contains(query) || description.contains(query);
    }).toList();

    final categoryOrder = <int, int>{};
    for (var i = 0; i < categories.length; i++) {
      categoryOrder[asInt(categories[i]['id'])] = i;
    }
    filtered.sort((a, b) {
      final aCategory = asInt(a['item_category_id']);
      final bCategory = asInt(b['item_category_id']);
      final aOrder = categoryOrder[aCategory] ?? categoryOrder.length;
      final bOrder = categoryOrder[bCategory] ?? categoryOrder.length;
      if (aOrder != bOrder) return aOrder - bOrder;
      if (aCategory != bCategory) return aCategory - bCategory;
      return asInt(a['id']) - asInt(b['id']);
    });
    return filtered;
  }

  String money(num value) {
    final amount = value.toStringAsFixed(asInt(setting['site_digit_after_decimal_point']) == 0 ? 2 : asInt(setting['site_digit_after_decimal_point']));
    if (asInt(setting['site_currency_position']) == 10) return '$amount $currency';
    return '$currency$amount';
  }

  String get categoryTitle {
    if (categoryId == null || categoryId == 0) {
      return strings.t('all_items');
    }
    for (final category in categories) {
      if (asInt(category['id']) == categoryId) return category['name']?.toString() ?? strings.t('menu');
    }
    return strings.t('menu');
  }

  Future<void> boot() async {
    booting = true;
    bootError = null;
    notifyListeners();
    CustomerPush.instance.attach(
      api: api,
      isSignedIn: () => signedIn,
      whatsapp: () => whatsapp,
      branchId: () => branchId,
      onPromo: refreshUnreadNotifications,
      onOpenInbox: requestOpenNotifications,
    );
    try {
      final prefs = await SharedPreferences.getInstance();
      final savedLanguage = prefs.getString('language') ?? 'az';
      lastOrderId = prefs.getInt('last-order-id');
      await setLanguage(savedLanguage, persist: false);
      final rawSession = prefs.getString('customer-session');
      if (rawSession != null) {
        final parsed = jsonDecode(rawSession);
        if (parsed is Map && parsed['token'] != null && parsed['whatsapp'] != null) {
          session = Map<String, dynamic>.from(parsed);
          api.customerToken = session!['token']?.toString();
        }
      }
      final rawCart = prefs.getString('cart');
      if (rawCart != null) {
        final parsed = jsonDecode(rawCart);
        if (parsed is List) {
          cart
            ..clear()
            ..addAll(parsed.whereType<Map>().map((row) => CartLine.fromJson(Map<String, dynamic>.from(row))));
        }
      }
      await refreshCatalog();
      await refreshUnreadNotifications();
      await CustomerPush.instance.configure(setting);
      if (signedIn) {
        try {
          final me = await api.get('frontend/customer/me', {
            if (branchId != null) 'branch_id': '$branchId',
          });
          final data = asMap(me);
          session = {
            ...session!,
            'whatsapp': data['whatsapp'] ?? session!['whatsapp'],
            'branch_id': data['branch_id'] ?? session!['branch_id'],
            'online_user_id': data['online_user_id'] ?? session!['online_user_id'],
          };
          await _saveSession();
        } catch (_) {
          await clearSession();
        }
      }
      await refreshUnreadNotifications();
      if (signedIn) {
        await CustomerPush.instance.registerIfReady(forcePermission: true);
      } else if (!kIsWeb) {
        await CustomerPush.instance.registerIfReady(forcePermission: true);
      }
    } catch (error) {
      bootError = error.toString();
    } finally {
      booting = false;
      notifyListeners();
    }
  }

  Future<void> setLanguage(String code, {bool persist = true}) async {
    strings = S(code);
    api.language = code;
    if (persist) {
      final prefs = await SharedPreferences.getInstance();
      await prefs.setString('language', code);
      notifyListeners();
      await refreshCatalog();
      if (branchId != null) await loadMenu();
      return;
    }
    notifyListeners();
  }

  Future<void> refreshCatalog() async {
    final results = await Future.wait([
      api.get('frontend/setting'),
      api.get('frontend/branch', {
        'paginate': '0',
        'order_column': 'id',
        'order_type': 'asc',
        'status': '5',
      }),
      api.get('table/item-category', {
        'paginate': '0',
        'order_column': 'sort',
        'order_type': 'asc',
        'status': '5',
      }),
      api.get('frontend/language'),
    ]);
    setting = asMap(results[0]);
    await CustomerPush.instance.configure(setting);
    branches = asList(results[1]).whereType<Map>().map((row) => Map<String, dynamic>.from(row)).toList();
    categories = asList(results[2]).whereType<Map>().map((row) => Map<String, dynamic>.from(row)).toList();
    languages = asList(results[3]).whereType<Map>().map((row) => Map<String, dynamic>.from(row)).toList();
    categoryId ??= 0;
    branchId ??= asInt(setting['site_default_branch']);
    if (branchId == 0 && branches.isNotEmpty) branchId = asInt(branches.first['id']);
    notifyListeners();
  }

  Future<void> loadMenu({int? forBranch}) async {
    if (forBranch != null) branchId = forBranch;
    final payload = await api.get('frontend/item', {
      'paginate': '0',
      'lite': '1',
      'order_column': 'id',
      'order_type': 'asc',
      if (branchId != null) 'branch_id': '$branchId',
    });
    items = asList(payload).whereType<Map>().map((row) => Map<String, dynamic>.from(row)).toList();
    notifyListeners();
  }

  Future<Map<String, dynamic>> itemDetails(int id) async {
    return asMap(await api.get('frontend/item/details/$id'));
  }

  Future<void> openTable(String raw) async {
    final slug = _tableSlug(raw);
    if (slug.isEmpty) throw ApiException('Table code is required');
    final payload = asMap(await api.get('table/dining-table/show/$slug'));
    table = payload;
    orderMode = 'table';
    branchId = asInt(payload['branch_id']);
    await loadMenu();
  }

  String _tableSlug(String raw) {
    final text = raw.trim();
    final uri = Uri.tryParse(text);
    if (uri != null && uri.pathSegments.isNotEmpty) {
      final segments = uri.pathSegments.where((part) => part.isNotEmpty).toList();
      final menuIndex = segments.indexOf('menu');
      if (menuIndex >= 0 && menuIndex + 1 < segments.length) return segments[menuIndex + 1];
      return segments.last;
    }
    return text;
  }

  void startOnline(int id) {
    orderMode = 'online';
    table = null;
    branchId = id;
    guestCheckout = false;
    notifyListeners();
  }

  void setSearch(String value) {
    search = value;
    notifyListeners();
  }

  void setCategory(int? id) {
    categoryId = id;
    notifyListeners();
  }

  void setItemType(int? type) {
    itemType = itemType == type ? null : type;
    notifyListeners();
  }

  void setGridDesign(bool value) {
    gridDesign = value;
    notifyListeners();
  }

  void addLine(CartLine line) {
    final index = cart.indexWhere((existing) => existing.signature == line.signature);
    if (index >= 0) {
      cart[index].quantity += line.quantity;
    } else {
      cart.add(line);
    }
    _saveCart();
    notifyListeners();
  }

  void changeQuantity(int index, int quantity) {
    if (quantity <= 0) {
      cart.removeAt(index);
    } else {
      cart[index].quantity = quantity;
    }
    _saveCart();
    notifyListeners();
  }

  void clearCart() {
    cart.clear();
    _saveCart();
    notifyListeners();
  }

  Future<void> signIn(String phone, String pin) async {
    final payload = await api.post('frontend/customer/signin', {
      'phone': phone,
      'branch_id': branchId,
      'pin': pin,
    });
    await _storeAuth(payload);
  }

  Future<void> signUp(String phone, String pin, String confirmation) async {
    final payload = await api.post('frontend/customer/signup', {
      'phone': phone,
      'branch_id': branchId,
      'pin': pin,
      'pin_confirmation': confirmation,
    });
    await _storeAuth(payload);
  }

  Future<void> signOut() async {
    try {
      await api.post('frontend/customer/logout', {});
    } catch (_) {}
    await clearSession();
  }

  Future<void> _storeAuth(dynamic payload) async {
    final data = asMap(payload);
    final user = data['user'] is Map ? Map<String, dynamic>.from(data['user'] as Map) : data;
    session = {
      'token': data['token'] ?? user['token'],
      'whatsapp': user['whatsapp'],
      'branch_id': user['branch_id'],
      'online_user_id': user['online_user_id'],
    };
    api.customerToken = session!['token']?.toString();
    guestCheckout = false;
    await _saveSession();
    await refreshUnreadNotifications();
    await CustomerPush.instance.registerIfReady(forcePermission: true);
    notifyListeners();
  }

  Future<void> clearSession() async {
    session = null;
    api.customerToken = null;
    unreadNotifications = 0;
    notifications = [];
    final prefs = await SharedPreferences.getInstance();
    await prefs.remove('customer-session');
    if (!kIsWeb) {
      await CustomerPush.instance.registerIfReady(forcePermission: false);
    } else {
      await CustomerPush.instance.refreshEnableState();
    }
    notifyListeners();
  }

  Future<void> enableCustomerPush() async {
    await CustomerPush.instance.registerIfReady(forcePermission: true);
    notifyListeners();
  }

  void requestOpenNotifications() {
    notificationOpenNonce++;
    notifyListeners();
  }

  Future<void> refreshUnreadNotifications() async {
    final items = await LocalNotificationStore.instance.load();
    notifications = items;
    unreadNotifications = LocalNotificationStore.instance.unreadCount(items);
    notifyListeners();
  }

  Future<List<Map<String, dynamic>>> loadNotifications() async {
    notifications = await LocalNotificationStore.instance.load();
    unreadNotifications = LocalNotificationStore.instance.unreadCount(notifications);
    notifyListeners();
    return notifications;
  }

  Future<void> markNotificationsRead({int? id}) async {
    notifications = await LocalNotificationStore.instance.markRead(id: id);
    unreadNotifications = LocalNotificationStore.instance.unreadCount(notifications);
    notifyListeners();
  }

  Future<void> _saveSession() async {
    final prefs = await SharedPreferences.getInstance();
    await prefs.setString('customer-session', jsonEncode(session));
  }

  Future<void> _saveCart() async {
    final prefs = await SharedPreferences.getInstance();
    await prefs.setString('cart', jsonEncode(cart.map((line) => line.toJson()).toList()));
  }

  Future<Map<String, dynamic>?> campaignProgress(String phone) async {
    try {
      return await lookupCampaign(phone);
    } catch (_) {
      return null;
    }
  }

  Future<Map<String, dynamic>?> cashbackProgress(String phone) async {
    try {
      return await lookupCashback(phone);
    } catch (_) {
      return null;
    }
  }

  Future<Map<String, dynamic>> lookupCampaign(String phone) async {
    return asMap(await api.post('frontend/campaign/progress', {
      'phone': phone,
      'branch_id': branchId,
    }));
  }

  Future<Map<String, dynamic>> lookupCashback(String phone) async {
    return asMap(await api.post('frontend/cashback/progress', {
      'phone': phone,
      'branch_id': branchId,
    }));
  }

  Future<List<Map<String, dynamic>>> campaigns({String? phone}) async {
    return asList(await api.get('frontend/campaign', {
      if (phone != null && phone.isNotEmpty) 'phone': phone,
      if (branchId != null) 'branch_id': '$branchId',
    })).whereType<Map>().map((row) => Map<String, dynamic>.from(row)).toList();
  }

  Future<List<Map<String, dynamic>>> cashbacks() async {
    return asList(await api.get('frontend/cashback')).whereType<Map>().map((row) => Map<String, dynamic>.from(row)).toList();
  }

  Future<void> joinCampaign(int campaignId, String phone, String pin) async {
    await api.post('frontend/campaign/join', {
      'campaign_id': campaignId,
      'phone': phone,
      'branch_id': branchId,
      if (pin.trim().isNotEmpty) 'redeem_pin': pin.trim(),
    });
  }

  Future<void> joinCashback(int cashbackId, String phone, String pin) async {
    await api.post('frontend/cashback/join', {
      'cashback_id': cashbackId,
      'phone': phone,
      'branch_id': branchId,
      if (pin.trim().isNotEmpty) 'redeem_pin': pin.trim(),
    });
  }

  Future<void> setRedeemPin(String phone, String pin) async {
    await api.post('frontend/redeem-pin/set', {
      'phone': phone,
      'branch_id': branchId,
      'pin': pin,
    });
  }

  bool cartHasCampaignItem(Map<String, dynamic>? status) {
    final free = status?['free_item'];
    if (free is! Map || free['id'] == null) return false;
    final itemId = asInt(free['id']);
    final variationId = free['variation_id'] == null ? null : asInt(free['variation_id']);
    return cart.any((line) {
      if (line.itemId != itemId) return false;
      if (variationId == null || variationId == 0) return true;
      return line.variationIds.values.contains(variationId);
    });
  }

  double distanceKm(String locationUrl) {
    final branch = currentBranch;
    if (branch == null) return 0;
    final match = RegExp(r'q=([\d.-]+),([\d.-]+)').firstMatch(locationUrl);
    if (match == null) return 0;
    final lat1 = asDouble(branch['latitude']);
    final lon1 = asDouble(branch['longitude']);
    final lat2 = double.tryParse(match.group(1)!) ?? 0;
    final lon2 = double.tryParse(match.group(2)!) ?? 0;
    if (lat1 == 0 || lon1 == 0) return 0;
    const earth = 6371.0;
    final dLat = _rad(lat2 - lat1);
    final dLon = _rad(lon2 - lon1);
    final a = sin(dLat / 2) * sin(dLat / 2) +
        cos(_rad(lat1)) * cos(_rad(lat2)) * sin(dLon / 2) * sin(dLon / 2);
    return earth * 2 * atan2(sqrt(a), sqrt(1 - a));
  }

  bool deliveryIsFree(String locationUrl) {
    final branch = currentBranch;
    if (branch == null || locationUrl.isEmpty) return false;
    final freeDistance = asDouble(branch['free_delivery_distance']);
    if (freeDistance <= 0) return false;
    final threshold = asDouble(branch['free_delivery_threshold']) == 0 ? 80.0 : asDouble(branch['free_delivery_threshold']);
    final distance = distanceKm(locationUrl);
    return subtotal >= threshold && distance <= freeDistance;
  }

  double deliveryCost(String locationUrl) {
    final branch = currentBranch;
    if (branch == null) return 0;
    final cost1 = asDouble(branch['delivery_cost_1']);
    final threshold2 = asDouble(branch['delivery_distance_threshold_2']);
    if (threshold2 <= 0) return cost1;
    final distance = distanceKm(locationUrl);
    final threshold1 = asDouble(branch['delivery_distance_threshold_1']);
    if (distance < threshold1) return cost1;
    if (distance < threshold2) {
      final cost2 = asDouble(branch['delivery_cost_2']);
      return cost2 == 0 ? cost1 : cost2;
    }
    final cost3 = asDouble(branch['delivery_cost_3']);
    if (cost3 != 0) return cost3;
    final cost2 = asDouble(branch['delivery_cost_2']);
    return cost2 == 0 ? cost1 : cost2;
  }

  Future<Map<String, dynamic>> placeOrder({
    required String phone,
    required String locationUrl,
    required String pickupOption,
    required bool campaignRedeem,
    required bool cashbackRedeem,
    required String redeemPin,
  }) async {
    final online = orderMode == 'online';
    final free = online && deliveryIsFree(locationUrl);
    final charge = !online
        ? 0.0
        : (pickupOption == 'pay_for_pickup_cost_now' && !free ? deliveryCost(locationUrl) : 0.0);
    final body = <String, dynamic>{
      'dining_table_id': online ? null : table?['id'],
      'customer_id': 2,
      'branch_id': branchId,
      'subtotal': subtotal,
      'discount': 0,
      'delivery_charge': charge,
      'delivery_time': null,
      'total': subtotal,
      'order_type': 20,
      'is_advance_order': 10,
      'source': 5,
      'address_id': null,
      'whatsapp_number': signedIn ? whatsapp : phone,
      'location_url': online ? locationUrl : '',
      'pickup_option': online ? (free ? 'free_delivery' : pickupOption) : null,
      'campaign_redeem': campaignRedeem,
      'cashback_redeem': cashbackRedeem,
      'redeem_pin': redeemPin,
      'items': jsonEncode(cart.map((line) => line.toOrderItem(branchId ?? 0)).toList()),
    };
    final payload = await api.post('table/dining-order', body);
    final order = asMap(payload);
    final orderId = asInt(order['id']);
    if (orderId > 0) {
      lastOrderId = orderId;
      final prefs = await SharedPreferences.getInstance();
      await prefs.setInt('last-order-id', orderId);
    }
    clearCart();
    notifyListeners();
    return order;
  }

  Future<Map<String, dynamic>> orderShow(int id) async {
    return asMap(await api.get('table/dining-order/show/$id'));
  }

  Future<List<Map<String, dynamic>>> track(String phone) async {
    final payload = await api.get('table/dining-order/track', {'phone_number': phone});
    return asList(payload).whereType<Map>().map((row) => Map<String, dynamic>.from(row)).toList();
  }

  double _rad(double degree) => degree * pi / 180;
}
