import 'package:flutter/material.dart';
import 'package:geolocator/geolocator.dart';
import 'package:mobile_scanner/mobile_scanner.dart';

import '../api/api_client.dart';
import '../models/cart_line.dart';
import '../state/app_state.dart';
import '../push/customer_push.dart';
import '../utils/order_whatsapp.dart';
import '../widgets/order_status_panel.dart';
import '../widgets/site_chrome.dart';
import 'promo_screens.dart';

void openCart(BuildContext context, AppState state) {
  Navigator.push(context, MaterialPageRoute(builder: (_) => CartScreen(state: state)));
}

class HomeScreen extends StatefulWidget {
  const HomeScreen({super.key, required this.state});

  final AppState state;

  @override
  State<HomeScreen> createState() => _HomeScreenState();
}

class _HomeScreenState extends State<HomeScreen> {
  int? selectedBranchId;
  bool opening = false;

  @override
  void initState() {
    super.initState();
    selectedBranchId = widget.state.branchId;
  }

  Future<void> _order() async {
    final id = selectedBranchId ?? widget.state.branchId;
    if (id == null) return;
    setState(() => opening = true);
    widget.state.startOnline(id);
    await widget.state.loadMenu();
    if (!mounted) return;
    setState(() => opening = false);
    Navigator.push(context, MaterialPageRoute(builder: (_) => MenuScreen(state: widget.state)));
  }

  @override
  Widget build(BuildContext context) {
    final state = widget.state;
    final t = state.strings.t;
    return AnimatedBuilder(
      animation: state,
      builder: (context, _) {
        selectedBranchId ??= state.branchId;
        return SitePage(
          body: Column(
            children: [
              SiteHeader(
                state: state,
                showBack: false,
                showLanguage: true,
                showMenuTools: false,
                onCart: () => openCart(context, state),
              ),
              Expanded(
                child: ListView(
                  padding: const EdgeInsets.fromLTRB(16, 16, 16, 24),
                  children: [
                    Text(t('online'), textAlign: TextAlign.center, style: const TextStyle(fontSize: 28, fontWeight: FontWeight.w700, color: brand)),
                    const SizedBox(height: 6),
                    Text(t('select_branch'), textAlign: TextAlign.center, style: const TextStyle(color: paragraph)),
                    const SizedBox(height: 16),
                    BranchDropdown(
                      state: state,
                      value: selectedBranchId,
                      onChanged: (id) => setState(() => selectedBranchId = id),
                    ),
                    const SizedBox(height: 12),
                    SizedBox(
                      width: double.infinity,
                      child: FilledButton(
                        style: FilledButton.styleFrom(backgroundColor: brand, shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(24)), padding: const EdgeInsets.symmetric(vertical: 12)),
                        onPressed: opening ? null : _order,
                        child: Text(t('order_online')),
                      ),
                    ),
                    const SizedBox(height: 16),
                    _OutlineAction(
                      title: t('table'),
                      onTap: () => Navigator.push(context, MaterialPageRoute(builder: (_) => TableStartScreen(state: state))),
                    ),
                    const SizedBox(height: 10),
                    _OutlineAction(
                      title: t('track'),
                      onTap: () => Navigator.push(context, MaterialPageRoute(builder: (_) => TrackScreen(state: state))),
                    ),
                    const SizedBox(height: 10),
                    _OutlineAction(
                      title: state.signedIn ? t('sign_out') : t('sign_in'),
                      icon: state.signedIn ? Icons.logout : Icons.login,
                      onTap: () {
                        if (state.signedIn) {
                          state.signOut();
                        } else {
                          Navigator.push(context, MaterialPageRoute(builder: (_) => AccountScreen(state: state, checkoutGate: false)));
                        }
                      },
                    ),
                    if (state.pushNeedsEnable) ...[
                      const SizedBox(height: 10),
                      _OutlineAction(
                        title: t('enable_notifications'),
                        onTap: () => state.enableCustomerPush(),
                      ),
                    ],
                  ],
                ),
              ),
              SiteFooter(
                state: state,
                branchId: selectedBranchId,
                onTrack: () => Navigator.push(context, MaterialPageRoute(builder: (_) => TrackScreen(state: state))),
                onCampaign: () => openCampaign(context, state),
                onCashback: () => openCashback(context, state),
              ),
            ],
          ),
        );
      },
    );
  }
}

class _OutlineAction extends StatelessWidget {
  const _OutlineAction({required this.title, required this.onTap, this.icon});

  final String title;
  final VoidCallback onTap;
  final IconData? icon;

  @override
  Widget build(BuildContext context) {
    return OutlinedButton(
      onPressed: onTap,
      style: OutlinedButton.styleFrom(
        foregroundColor: heading,
        side: const BorderSide(color: Color(0xFFE5E7EB)),
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(24)),
        padding: const EdgeInsets.symmetric(vertical: 14),
      ),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.center,
        mainAxisSize: MainAxisSize.min,
        children: [
          if (icon != null) ...[
            Icon(icon, size: 18, color: heading),
            const SizedBox(width: 8),
          ],
          Text(title),
        ],
      ),
    );
  }
}

class BranchScreen extends StatefulWidget {
  const BranchScreen({super.key, required this.state});

  final AppState state;

  @override
  State<BranchScreen> createState() => _BranchScreenState();
}

class _BranchScreenState extends State<BranchScreen> {
  int? selectedBranchId;

  @override
  void initState() {
    super.initState();
    selectedBranchId = widget.state.branchId;
  }

  @override
  Widget build(BuildContext context) {
    final state = widget.state;
    return SitePage(
      body: Column(
        children: [
          SiteHeader(state: state, showMenuTools: false, onCart: () => openCart(context, state)),
          Expanded(
            child: ListView(
              padding: const EdgeInsets.all(16),
              children: [
                Text(state.strings.t('select_branch'), style: const TextStyle(fontSize: 22, fontWeight: FontWeight.w700, color: brand)),
                const SizedBox(height: 16),
                BranchDropdown(
                  state: state,
                  value: selectedBranchId,
                  onChanged: (id) => setState(() => selectedBranchId = id),
                ),
                const SizedBox(height: 12),
                FilledButton(
                  style: FilledButton.styleFrom(backgroundColor: brand, shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(24))),
                  onPressed: () async {
                    final id = selectedBranchId ?? state.branchId;
                    if (id == null) return;
                    state.startOnline(id);
                    await state.loadMenu();
                    if (!context.mounted) return;
                    Navigator.pop(context);
                  },
                  child: Text(state.strings.t('order_now')),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

class TableStartScreen extends StatefulWidget {
  const TableStartScreen({super.key, required this.state});

  final AppState state;

  @override
  State<TableStartScreen> createState() => _TableStartScreenState();
}

class _TableStartScreenState extends State<TableStartScreen> {
  String? error;
  bool loading = false;
  bool scanning = true;

  Future<void> _openScannedTable(String raw) async {
    if (!scanning || loading) return;
    setState(() {
      loading = true;
      scanning = false;
      error = null;
    });
    try {
      await widget.state.openTable(raw);
      if (!mounted) return;
      Navigator.pushReplacement(context, MaterialPageRoute(builder: (_) => MenuScreen(state: widget.state)));
    } catch (e) {
      if (!mounted) return;
      setState(() {
        error = e.toString();
        loading = false;
        scanning = true;
      });
    }
  }

  void _onDetect(BarcodeCapture capture) {
    for (final barcode in capture.barcodes) {
      final raw = barcode.rawValue?.trim() ?? '';
      if (raw.isNotEmpty) {
        _openScannedTable(raw);
        return;
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final t = widget.state.strings.t;
    return SitePage(
      body: Column(
        children: [
          SiteHeader(state: widget.state, showMenuTools: false, onCart: () => openCart(context, widget.state)),
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 16, 16, 8),
            child: Column(
              children: [
                Text(t('table'), style: const TextStyle(fontSize: 22, fontWeight: FontWeight.w600, color: heading)),
                const SizedBox(height: 8),
                Text(t('scan_qr'), textAlign: TextAlign.center, style: const TextStyle(color: paragraph)),
                if (error != null) Padding(padding: const EdgeInsets.only(top: 8), child: Text(error!, textAlign: TextAlign.center, style: const TextStyle(color: Colors.red))),
                if (loading) Padding(padding: const EdgeInsets.only(top: 8), child: Text(t('loading'), style: const TextStyle(color: paragraph))),
              ],
            ),
          ),
          Expanded(
            child: Padding(
              padding: const EdgeInsets.fromLTRB(16, 8, 16, 16),
              child: ClipRRect(
                borderRadius: BorderRadius.circular(16),
                child: MobileScanner(
                  onDetect: _onDetect,
                  errorBuilder: (context, error) {
                    return ColoredBox(
                      color: surface,
                      child: Center(
                        child: Padding(
                          padding: const EdgeInsets.all(16),
                          child: Text(t('camera_needed'), textAlign: TextAlign.center, style: const TextStyle(color: heading)),
                        ),
                      ),
                    );
                  },
                ),
              ),
            ),
          ),
        ],
      ),
    );
  }
}

class MenuScreen extends StatelessWidget {
  const MenuScreen({super.key, required this.state});

  final AppState state;

  @override
  Widget build(BuildContext context) {
    final t = state.strings.t;
    return AnimatedBuilder(
      animation: state,
      builder: (context, _) {
        return SitePage(
          body: Column(
            children: [
              SiteHeader(
                state: state,
                showBack: false,
                onCart: () => openCart(context, state),
                onBranch: () => Navigator.push(context, MaterialPageRoute(builder: (_) => BranchScreen(state: state))),
                onCashback: () => openCashback(context, state),
                onCampaign: () => openCampaign(context, state),
                onFollow: () => Navigator.push(context, MaterialPageRoute(builder: (_) => TrackScreen(state: state))),
              ),
              Expanded(
                child: ListView(
                  padding: const EdgeInsets.fromLTRB(12, 12, 12, 24),
                  children: [
                    TextField(
                      onChanged: state.setSearch,
                      style: const TextStyle(fontSize: 12, fontFamily: 'Rubik', fontFamilyFallback: ['NotoSans'], color: heading),
                      decoration: InputDecoration(
                        hintText: t('search'),
                        hintStyle: const TextStyle(fontSize: 12, fontFamily: 'Rubik', fontFamilyFallback: ['NotoSans'], color: paragraph),
                        prefixIcon: const Icon(Icons.search, color: paragraph, size: 18),
                        filled: true,
                        fillColor: chip,
                        isDense: true,
                        contentPadding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
                        border: OutlineInputBorder(borderRadius: BorderRadius.circular(24), borderSide: BorderSide.none),
                      ),
                    ),
                    const SizedBox(height: 16),
                    SizedBox(
                      height: 108,
                      child: ListView(
                        scrollDirection: Axis.horizontal,
                        children: [
                          for (final category in state.categories)
                            _CategoryCard(
                              category: category,
                              label: asInt(category['id']) == 0 ? t('all_items') : (category['name']?.toString() ?? ''),
                              selected: (state.categoryId ?? 0) == asInt(category['id']),
                              onTap: () => state.setCategory(asInt(category['id'])),
                            ),
                        ],
                      ),
                    ),
                    const SizedBox(height: 12),
                    Row(
                      children: [
                        _TypeChip(
                          label: t('non_veg'),
                          iconUrl: state.setting['image_vag']?.toString(),
                          selected: state.itemType == 10,
                          onTap: () => state.setItemType(10),
                        ),
                        const SizedBox(width: 12),
                        _TypeChip(
                          label: t('veg'),
                          iconUrl: state.setting['image_non_vag']?.toString(),
                          selected: state.itemType == 5,
                          onTap: () => state.setItemType(5),
                        ),
                      ],
                    ),
                    const SizedBox(height: 16),
                    Row(
                      children: [
                        Expanded(
                          child: Text(
                            state.categoryTitle,
                            style: const TextStyle(fontSize: 26, height: 40 / 26, fontFamily: 'Rubik', fontFamilyFallback: ['NotoSans'], fontWeight: FontWeight.w600, color: brand),
                          ),
                        ),
                        _ViewToggleButton(
                          active: !state.gridDesign,
                          onTap: () => state.setGridDesign(false),
                          child: _ViewToggleIcon(grid: false, color: !state.gridDesign ? Colors.white : const Color(0xFFC4C6D4)),
                        ),
                        const SizedBox(width: 8),
                        _ViewToggleButton(
                          active: state.gridDesign,
                          onTap: () => state.setGridDesign(true),
                          child: _ViewToggleIcon(grid: true, color: state.gridDesign ? Colors.white : const Color(0xFFC4C6D4)),
                        ),
                      ],
                    ),
                    if (state.visibleItems.isEmpty)
                      Padding(
                        padding: const EdgeInsets.only(top: 48),
                        child: Column(
                          children: [
                            const Icon(Icons.sentiment_dissatisfied_outlined, size: 40, color: paragraph),
                            const SizedBox(height: 8),
                            Text(t('no_items_found'), style: const TextStyle(fontSize: 13, fontFamily: 'Rubik', fontFamilyFallback: ['NotoSans'], color: paragraph)),
                          ],
                        ),
                      )
                    else if (state.gridDesign)
                      GridView.builder(
                        shrinkWrap: true,
                        physics: const NeverScrollableScrollPhysics(),
                        itemCount: state.visibleItems.length,
                        gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(crossAxisCount: 2, mainAxisSpacing: 12, crossAxisSpacing: 12, childAspectRatio: 0.78),
                        itemBuilder: (context, index) => _GridItem(state: state, item: state.visibleItems[index]),
                      )
                    else
                      for (final item in state.visibleItems) _ListItem(state: state, item: item),
                  ],
                ),
              ),
            ],
          ),
        );
      },
    );
  }
}

class _CategoryCard extends StatelessWidget {
  const _CategoryCard({required this.category, required this.label, required this.selected, required this.onTap});

  final Map<String, dynamic> category;
  final String label;
  final bool selected;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return GestureDetector(
      onTap: onTap,
      child: Container(
        width: 128,
        margin: const EdgeInsets.only(right: 12),
        padding: const EdgeInsets.all(12),
        decoration: BoxDecoration(
          color: selected ? brandLight : surface,
          borderRadius: BorderRadius.circular(16),
          border: Border(bottom: BorderSide(color: selected ? brand : Colors.transparent, width: 2)),
        ),
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            SiteImage(url: category['thumb']?.toString(), width: 56, height: 40, fit: BoxFit.contain, radius: 0),
            const SizedBox(height: 12),
            Text(
              label,
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
              style: const TextStyle(fontSize: 12, fontFamily: 'Rubik', fontFamilyFallback: ['NotoSans'], fontWeight: FontWeight.w500, color: heading),
            ),
          ],
        ),
      ),
    );
  }
}

class _ViewToggleButton extends StatelessWidget {
  const _ViewToggleButton({required this.active, required this.onTap, required this.child});

  final bool active;
  final VoidCallback onTap;
  final Widget child;

  @override
  Widget build(BuildContext context) {
    return GestureDetector(
      onTap: onTap,
      child: Container(
        width: 28,
        height: 28,
        decoration: BoxDecoration(
          color: active ? brand : const Color(0xFFEFF0F6),
          borderRadius: BorderRadius.circular(8),
        ),
        child: Center(child: child),
      ),
    );
  }
}

class _ViewToggleIcon extends StatelessWidget {
  const _ViewToggleIcon({required this.grid, required this.color});

  final bool grid;
  final Color color;

  @override
  Widget build(BuildContext context) {
    if (grid) {
      return SizedBox(
        width: 14,
        height: 14,
        child: GridView.count(
          crossAxisCount: 2,
          mainAxisSpacing: 3,
          crossAxisSpacing: 3,
          physics: const NeverScrollableScrollPhysics(),
          children: List.generate(
            4,
            (_) => DecoratedBox(decoration: BoxDecoration(color: color, borderRadius: BorderRadius.circular(2))),
          ),
        ),
      );
    }
    return SizedBox(
      width: 14,
      height: 14,
      child: Column(
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        children: [
          Container(height: 5, decoration: BoxDecoration(color: color, borderRadius: BorderRadius.circular(2))),
          Container(height: 5, decoration: BoxDecoration(color: color, borderRadius: BorderRadius.circular(2))),
        ],
      ),
    );
  }
}

class _TypeChip extends StatelessWidget {
  const _TypeChip({required this.label, required this.selected, required this.onTap, this.iconUrl});

  final String label;
  final bool selected;
  final VoidCallback onTap;
  final String? iconUrl;

  @override
  Widget build(BuildContext context) {
    return GestureDetector(
      onTap: onTap,
      child: Container(
        height: 40,
        padding: const EdgeInsets.fromLTRB(12, 6, 16, 6),
        decoration: BoxDecoration(
          color: selected ? Colors.white : chip,
          borderRadius: BorderRadius.circular(24),
          boxShadow: selected ? const [BoxShadow(color: Color(0x1A1F1F39), blurRadius: 10, offset: Offset(0, 2))] : null,
        ),
        child: Row(
          mainAxisSize: MainAxisSize.min,
          children: [
            SiteImage(url: iconUrl, width: 24, height: 24, fit: BoxFit.contain, radius: 0),
            const SizedBox(width: 12),
            Text(label, style: const TextStyle(fontSize: 14, fontFamily: 'Rubik', fontFamilyFallback: ['NotoSans'], fontWeight: FontWeight.w500, color: heading)),
          ],
        ),
      ),
    );
  }
}

class _ListItem extends StatelessWidget {
  const _ListItem({required this.state, required this.item});

  final AppState state;
  final Map<String, dynamic> item;

  @override
  Widget build(BuildContext context) {
    return GestureDetector(
      onTap: () => showItemSheet(context, state, asInt(item['id'])),
      child: Container(
        height: 120,
        margin: const EdgeInsets.only(bottom: 12),
        decoration: BoxDecoration(border: Border.all(color: line), borderRadius: BorderRadius.circular(8), color: Colors.white),
        clipBehavior: Clip.antiAlias,
        child: Row(
          children: [
            SiteImage(url: item['thumb']?.toString() ?? item['cover']?.toString(), width: 112, height: 120, radius: 0),
            Expanded(
              child: Padding(
                padding: const EdgeInsets.all(12),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      item['name']?.toString() ?? '',
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: const TextStyle(fontSize: 14, fontFamily: 'Rubik', fontFamilyFallback: ['NotoSans'], fontWeight: FontWeight.w600, color: heading),
                    ),
                    const SizedBox(height: 4),
                    Text(
                      item['description']?.toString() ?? '',
                      maxLines: 2,
                      overflow: TextOverflow.ellipsis,
                      style: const TextStyle(fontSize: 12, fontFamily: 'Rubik', fontFamilyFallback: ['NotoSans'], color: paragraph),
                    ),
                    const Spacer(),
                    Row(
                      children: [
                        if (itemOriginalPrice(item, state) != null) ...[
                          Text(
                            itemOriginalPrice(item, state)!,
                            style: const TextStyle(fontSize: 13, fontFamily: 'Rubik', fontFamilyFallback: ['NotoSans'], color: paragraph, decoration: TextDecoration.lineThrough),
                          ),
                          const SizedBox(width: 6),
                        ],
                        Text(itemPrice(item, state), style: const TextStyle(fontSize: 18, fontFamily: 'Rubik', fontFamilyFallback: ['NotoSans'], fontWeight: FontWeight.w500, color: heading)),
                        const Spacer(),
                        _AddPill(label: state.strings.t('add_short'), onTap: () => showItemSheet(context, state, asInt(item['id']))),
                      ],
                    ),
                  ],
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class _GridItem extends StatelessWidget {
  const _GridItem({required this.state, required this.item});

  final AppState state;
  final Map<String, dynamic> item;

  @override
  Widget build(BuildContext context) {
    return GestureDetector(
      onTap: () => showItemSheet(context, state, asInt(item['id'])),
      child: Container(
        decoration: BoxDecoration(border: Border.all(color: line), borderRadius: BorderRadius.circular(16), color: Colors.white),
        clipBehavior: Clip.antiAlias,
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            SiteImage(url: item['cover']?.toString() ?? item['thumb']?.toString(), width: double.infinity, height: 118, radius: 0),
            Expanded(
              child: Padding(
                padding: const EdgeInsets.fromLTRB(10, 8, 10, 10),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      item['name']?.toString() ?? '',
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: const TextStyle(fontSize: 14, fontFamily: 'Rubik', fontFamilyFallback: ['NotoSans'], fontWeight: FontWeight.w600, color: heading),
                    ),
                    const SizedBox(height: 4),
                    Text(
                      item['description']?.toString() ?? '',
                      maxLines: 2,
                      overflow: TextOverflow.ellipsis,
                      style: const TextStyle(fontSize: 12, fontFamily: 'Rubik', fontFamilyFallback: ['NotoSans'], color: paragraph),
                    ),
                    const Spacer(),
                    Row(
                      children: [
                        Expanded(
                          child: Wrap(
                            crossAxisAlignment: WrapCrossAlignment.center,
                            spacing: 6,
                            children: [
                              if (itemOriginalPrice(item, state) != null)
                                Text(
                                  itemOriginalPrice(item, state)!,
                                  style: const TextStyle(fontSize: 12, fontFamily: 'Rubik', fontFamilyFallback: ['NotoSans'], color: paragraph, decoration: TextDecoration.lineThrough),
                                ),
                              Text(itemPrice(item, state), style: const TextStyle(fontSize: 18, fontFamily: 'Rubik', fontFamilyFallback: ['NotoSans'], fontWeight: FontWeight.w500, color: heading)),
                            ],
                          ),
                        ),
                        _AddPill(label: state.strings.t('add_short'), onTap: () => showItemSheet(context, state, asInt(item['id']))),
                      ],
                    ),
                  ],
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class _AddPill extends StatelessWidget {
  const _AddPill({required this.label, required this.onTap});

  final String label;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return GestureDetector(
      onTap: onTap,
      child: Container(
        height: 24,
        padding: const EdgeInsets.symmetric(horizontal: 8),
        decoration: BoxDecoration(
          color: brand,
          borderRadius: BorderRadius.circular(24),
          boxShadow: const [
            BoxShadow(color: Color(0x1A000000), blurRadius: 6, offset: Offset(0, 4), spreadRadius: -1),
            BoxShadow(color: Color(0x1A000000), blurRadius: 4, offset: Offset(0, 2), spreadRadius: -2),
          ],
        ),
        child: Row(
          mainAxisSize: MainAxisSize.min,
          children: [
            const Icon(Icons.shopping_bag_outlined, size: 14, color: Colors.white),
            const SizedBox(width: 4),
            Text(label, style: const TextStyle(fontSize: 12, fontFamily: 'Rubik', fontFamilyFallback: ['NotoSans'], color: Colors.white)),
          ],
        ),
      ),
    );
  }
}

Future<void> showItemSheet(BuildContext context, AppState state, int itemId) async {
  showModalBottomSheet(
    context: context,
    isScrollControlled: true,
    useSafeArea: true,
    backgroundColor: Colors.white,
    shape: const RoundedRectangleBorder(borderRadius: BorderRadius.vertical(top: Radius.circular(16))),
    builder: (context) => ItemSheet(state: state, itemId: itemId),
  );
}

class ItemSheet extends StatefulWidget {
  const ItemSheet({super.key, required this.state, required this.itemId});

  final AppState state;
  final int itemId;

  @override
  State<ItemSheet> createState() => _ItemSheetState();
}

class _ItemSheetState extends State<ItemSheet> {
  Map<String, dynamic>? item;
  String? error;
  final variationIds = <String, int>{};
  final variationNames = <String, String>{};
  final extraIds = <int>[];
  final extraNames = <String>[];
  int quantity = 1;
  final note = TextEditingController();

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    try {
      final details = await widget.state.itemDetails(widget.itemId);
      final attributes = _attributes(details);
      for (final attribute in attributes) {
        final options = _variationsFor(details, attribute['id']);
        if (options.isNotEmpty) {
          variationIds['${attribute['id']}'] = asInt(options.first['id']);
          variationNames[attribute['name']?.toString() ?? ''] = options.first['name']?.toString() ?? '';
        }
      }
      setState(() => item = details);
    } catch (e) {
      setState(() => error = e.toString());
    }
  }

  List<Map<String, dynamic>> _attributes(Map<String, dynamic> details) {
    final raw = details['itemAttributes'];
    if (raw is List) return raw.whereType<Map>().map((row) => Map<String, dynamic>.from(row)).toList();
    return const [];
  }

  List<Map<String, dynamic>> _variationsFor(Map<String, dynamic> details, dynamic attributeId) {
    final raw = details['variations'];
    dynamic group;
    if (raw is Map) group = raw['$attributeId'] ?? raw[attributeId];
    if (group is List) return group.whereType<Map>().map((row) => Map<String, dynamic>.from(row)).toList();
    return const [];
  }

  double get unitPrice {
    final details = item;
    if (details == null) return 0;
    final offers = details['offer'];
    var price = asDouble(details['convert_price']);
    if (offers is List && offers.isNotEmpty && offers.first is Map) {
      price = asDouble((offers.first as Map)['convert_price']);
    }
    var variationTotal = 0.0;
    for (final attribute in _attributes(details)) {
      final selected = variationIds['${attribute['id']}'];
      for (final variation in _variationsFor(details, attribute['id'])) {
        if (asInt(variation['id']) == selected) variationTotal += asDouble(variation['convert_price']);
      }
    }
    var extraTotal = 0.0;
    final extras = details['extras'];
    if (extras is List) {
      for (final extra in extras.whereType<Map>()) {
        if (extraIds.contains(asInt(extra['id']))) extraTotal += asDouble(extra['convert_price']);
      }
    }
    return price + variationTotal + extraTotal;
  }

  void _addToCart(Map<String, dynamic> details) {
    var variationTotal = 0.0;
    for (final attribute in _attributes(details)) {
      final selected = variationIds['${attribute['id']}'];
      for (final variation in _variationsFor(details, attribute['id'])) {
        if (asInt(variation['id']) == selected) variationTotal += asDouble(variation['convert_price']);
      }
    }
    var extraTotal = 0.0;
    if (details['extras'] is List) {
      for (final extra in (details['extras'] as List).whereType<Map>()) {
        if (extraIds.contains(asInt(extra['id']))) extraTotal += asDouble(extra['convert_price']);
      }
    }
    final offers = details['offer'];
    var price = asDouble(details['convert_price']);
    if (offers is List && offers.isNotEmpty && offers.first is Map) {
      price = asDouble((offers.first as Map)['convert_price']);
    }
    widget.state.addLine(CartLine(
      itemId: widget.itemId,
      name: details['name']?.toString() ?? '',
      image: details['thumb']?.toString() ?? '',
      quantity: quantity,
      convertPrice: price,
      variationIds: Map<String, int>.from(variationIds),
      variationNames: Map<String, String>.from(variationNames),
      extraIds: [...extraIds],
      extraNames: [...extraNames],
      variationTotal: variationTotal,
      extraTotal: extraTotal,
      instruction: note.text.trim(),
    ));
    Navigator.pop(context);
  }

  @override
  Widget build(BuildContext context) {
    final t = widget.state.strings.t;
    final details = item;
    final keyboardInset = MediaQuery.of(context).viewInsets.bottom;
    return Padding(
      padding: EdgeInsets.only(bottom: keyboardInset),
      child: SizedBox(
        height: MediaQuery.of(context).size.height * 0.86,
        child: details == null
            ? Column(
                children: [
                  Align(
                    alignment: Alignment.centerLeft,
                    child: IconButton(
                      tooltip: t('back'),
                      onPressed: () => Navigator.pop(context),
                      icon: const Icon(Icons.arrow_back, color: heading),
                    ),
                  ),
                  Expanded(child: Center(child: error == null ? const CircularProgressIndicator(color: brand) : Text(error!))),
                ],
              )
            : Column(
                children: [
                  Expanded(
                    child: ListView(
                      padding: const EdgeInsets.fromLTRB(16, 8, 16, 16),
                      children: [
                        Align(
                          alignment: Alignment.centerLeft,
                          child: IconButton(
                            tooltip: t('back'),
                            onPressed: () => Navigator.pop(context),
                            icon: const Icon(Icons.arrow_back, color: heading),
                          ),
                        ),
                        Row(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      SiteImage(url: details['thumb']?.toString(), width: 72, height: 72),
                      const SizedBox(width: 12),
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(details['name']?.toString() ?? '', style: const TextStyle(fontWeight: FontWeight.w600, color: heading)),
                            Text(details['description']?.toString() ?? '', style: const TextStyle(fontSize: 12, color: paragraph)),
                            Row(
                              children: [
                                if (itemOriginalPrice(details, widget.state) != null) ...[
                                  Text(
                                    itemOriginalPrice(details, widget.state)!,
                                    style: const TextStyle(fontSize: 12, color: paragraph, decoration: TextDecoration.lineThrough),
                                  ),
                                  const SizedBox(width: 6),
                                ],
                                Text(itemPrice(details, widget.state), style: const TextStyle(fontWeight: FontWeight.w600, color: heading)),
                              ],
                            ),
                          ],
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 16),
                  Row(
                    children: [
                      Text('${t('quantity')}:', style: const TextStyle(fontWeight: FontWeight.w500, color: heading)),
                      const SizedBox(width: 8),
                      _QtyButton(icon: Icons.remove, onTap: () => setState(() => quantity = quantity > 1 ? quantity - 1 : 1)),
                      Padding(padding: const EdgeInsets.symmetric(horizontal: 8), child: Text('$quantity', style: const TextStyle(fontWeight: FontWeight.w600))),
                      _QtyButton(icon: Icons.add, onTap: () => setState(() => quantity++)),
                    ],
                  ),
                  const SizedBox(height: 12),
                  for (final attribute in _attributes(details)) ...[
                    Text(attribute['name']?.toString() ?? '', style: const TextStyle(fontWeight: FontWeight.w500, color: heading)),
                    const SizedBox(height: 8),
                    Wrap(
                      spacing: 8,
                      runSpacing: 8,
                      children: [
                        for (final variation in _variationsFor(details, attribute['id']))
                          _ChoiceTile(
                            title: variation['name']?.toString() ?? '',
                            subtitle: asDouble(variation['price']) > 0 ? '+${variation['currency_price']}' : '',
                            selected: variationIds['${attribute['id']}'] == asInt(variation['id']),
                            onTap: () {
                              setState(() {
                                variationIds['${attribute['id']}'] = asInt(variation['id']);
                                variationNames[attribute['name']?.toString() ?? ''] = variation['name']?.toString() ?? '';
                              });
                            },
                          ),
                      ],
                    ),
                    const SizedBox(height: 12),
                  ],
                  if (details['extras'] is List && (details['extras'] as List).isNotEmpty) ...[
                    Text(t('extras'), style: const TextStyle(fontWeight: FontWeight.w500, color: heading)),
                    const SizedBox(height: 8),
                    Wrap(
                      spacing: 8,
                      runSpacing: 8,
                      children: [
                        for (final extra in (details['extras'] as List).whereType<Map>())
                          _ChoiceTile(
                            title: extra['name']?.toString() ?? '',
                            subtitle: '+${extra['currency_price'] ?? ''}',
                            selected: extraIds.contains(asInt(extra['id'])),
                            onTap: () {
                              setState(() {
                                final id = asInt(extra['id']);
                                if (extraIds.contains(id)) {
                                  final index = extraIds.indexOf(id);
                                  extraIds.removeAt(index);
                                  if (index < extraNames.length) extraNames.removeAt(index);
                                } else {
                                  extraIds.add(id);
                                  extraNames.add(extra['name']?.toString() ?? '');
                                }
                              });
                            },
                          ),
                      ],
                    ),
                  ],
                        const SizedBox(height: 12),
                        TextField(controller: note, decoration: siteField(t('note'))),
                      ],
                    ),
                  ),
                  SafeArea(
                    top: false,
                    child: Container(
                      width: double.infinity,
                      padding: const EdgeInsets.fromLTRB(16, 10, 16, 12),
                      decoration: BoxDecoration(
                        color: Colors.white,
                        border: Border(top: BorderSide(color: line)),
                        boxShadow: [
                          BoxShadow(
                            color: Colors.black.withValues(alpha: 0.06),
                            blurRadius: 12,
                            offset: const Offset(0, -4),
                          ),
                        ],
                      ),
                      child: Row(
                        children: [
                          Text(
                            widget.state.money(unitPrice * quantity),
                            style: const TextStyle(fontSize: 20, fontWeight: FontWeight.w700, color: heading),
                          ),
                          const SizedBox(width: 12),
                          Expanded(
                            child: FilledButton(
                              style: FilledButton.styleFrom(
                                backgroundColor: brand,
                                minimumSize: const Size.fromHeight(48),
                                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(24)),
                              ),
                              onPressed: () => _addToCart(details),
                              child: Text(t('add')),
                            ),
                          ),
                        ],
                      ),
                    ),
                  ),
                ],
              ),
      ),
    );
  }
}

class _QtyButton extends StatelessWidget {
  const _QtyButton({required this.icon, required this.onTap});

  final IconData icon;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return InkWell(
      onTap: onTap,
      child: Container(
        width: 22,
        height: 22,
        decoration: BoxDecoration(shape: BoxShape.circle, border: Border.all(color: brand)),
        child: Icon(icon, size: 12, color: brand),
      ),
    );
  }
}

class _ChoiceTile extends StatelessWidget {
  const _ChoiceTile({required this.title, required this.subtitle, required this.selected, required this.onTap});

  final String title;
  final String subtitle;
  final bool selected;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return GestureDetector(
      onTap: onTap,
      child: Container(
        constraints: const BoxConstraints(minWidth: 120, minHeight: 52),
        padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
        decoration: BoxDecoration(
          color: selected ? brandLight : surface,
          borderRadius: BorderRadius.circular(8),
          border: Border.all(color: selected ? brand : surface),
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(title, style: const TextStyle(fontSize: 12, color: heading)),
            if (subtitle.isNotEmpty) Text(subtitle, style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w500, color: heading)),
          ],
        ),
      ),
    );
  }
}

class CartScreen extends StatelessWidget {
  const CartScreen({super.key, required this.state});

  final AppState state;

  @override
  Widget build(BuildContext context) {
    final t = state.strings.t;
    return AnimatedBuilder(
      animation: state,
      builder: (context, _) {
        return SitePage(
          body: Column(
            children: [
              SiteHeader(state: state, showMenuTools: false, onCart: () {}),
              Padding(
                padding: const EdgeInsets.fromLTRB(16, 12, 16, 0),
                child: Text(t('my_cart'), textAlign: TextAlign.center, style: const TextStyle(fontSize: 20, fontWeight: FontWeight.w600, color: heading)),
              ),
              Expanded(
                child: state.cart.isEmpty
                    ? Center(child: Text(t('empty_cart'), style: const TextStyle(color: paragraph)))
                    : ListView(
                        padding: const EdgeInsets.all(16),
                        children: [
                          for (var i = 0; i < state.cart.length; i++)
                            Padding(
                              padding: const EdgeInsets.only(bottom: 12),
                              child: Row(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  SiteImage(url: state.cart[i].image, width: 64, height: 64),
                                  const SizedBox(width: 10),
                                  Expanded(
                                    child: Column(
                                      crossAxisAlignment: CrossAxisAlignment.start,
                                      children: [
                                        Text(state.cart[i].name, style: const TextStyle(fontWeight: FontWeight.w500, color: heading)),
                                        Text(state.cart[i].variationNames.values.join(', '), style: const TextStyle(fontSize: 12, color: paragraph)),
                                        if (state.cart[i].extraNames.isNotEmpty)
                                          Text('${t('extras')}: ${state.cart[i].extraNames.join(', ')}', style: const TextStyle(fontSize: 12, color: paragraph)),
                                        Row(
                                          children: [
                                            Text(state.money(state.cart[i].total), style: const TextStyle(fontWeight: FontWeight.w600, color: heading)),
                                            const Spacer(),
                                            _QtyButton(icon: state.cart[i].quantity == 1 ? Icons.delete_outline : Icons.remove, onTap: () => state.changeQuantity(i, state.cart[i].quantity - 1)),
                                            Padding(padding: const EdgeInsets.symmetric(horizontal: 8), child: Text('${state.cart[i].quantity}')),
                                            _QtyButton(icon: Icons.add, onTap: () => state.changeQuantity(i, state.cart[i].quantity + 1)),
                                          ],
                                        ),
                                      ],
                                    ),
                                  ),
                                ],
                              ),
                            ),
                        ],
                      ),
              ),
              if (state.cart.isNotEmpty)
                Padding(
                  padding: const EdgeInsets.all(16),
                  child: Column(
                    children: [
                      Container(
                        padding: const EdgeInsets.all(12),
                        decoration: BoxDecoration(border: Border.all(color: line), borderRadius: BorderRadius.circular(12)),
                        child: Row(
                          children: [
                            Text(t('subtotal'), style: const TextStyle(fontWeight: FontWeight.w500, color: heading)),
                            const Spacer(),
                            Text(state.money(state.subtotal), style: const TextStyle(fontWeight: FontWeight.w600, color: Color(0xFF1AB759))),
                          ],
                        ),
                      ),
                      const SizedBox(height: 12),
                      SizedBox(
                        width: double.infinity,
                        child: FilledButton(
                          style: FilledButton.styleFrom(backgroundColor: brand, minimumSize: const Size.fromHeight(48), shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(24))),
                          onPressed: () {
                            if (state.signedIn || state.guestCheckout) {
                              Navigator.push(context, MaterialPageRoute(builder: (_) => CheckoutScreen(state: state)));
                            } else {
                              Navigator.push(context, MaterialPageRoute(builder: (_) => AccountGateScreen(state: state)));
                            }
                          },
                          child: Text(t('proceed')),
                        ),
                      ),
                    ],
                  ),
                ),
            ],
          ),
        );
      },
    );
  }
}

class AccountGateScreen extends StatelessWidget {
  const AccountGateScreen({super.key, required this.state});

  final AppState state;

  @override
  Widget build(BuildContext context) {
    return AccountScreen(state: state, checkoutGate: true);
  }
}

class AccountScreen extends StatefulWidget {
  const AccountScreen({super.key, required this.state, this.signup = false, this.checkoutGate = true});

  final AppState state;
  final bool signup;
  final bool checkoutGate;

  @override
  State<AccountScreen> createState() => _AccountScreenState();
}

class _AccountScreenState extends State<AccountScreen> {
  late bool signup = widget.signup;
  final phone = TextEditingController();
  final pin = TextEditingController();
  final pinAgain = TextEditingController();
  String? error;
  bool loading = false;

  @override
  void initState() {
    super.initState();
    if (widget.state.signedIn) {
      WidgetsBinding.instance.addPostFrameCallback((_) => _afterAuth());
    }
  }

  String get fullPhone => buildPhone('+994', phone.text);

  void _goCheckout({bool guest = false}) {
    if (!mounted) return;
    if (guest) widget.state.guestCheckout = true;
    Navigator.pushAndRemoveUntil(
      context,
      MaterialPageRoute(builder: (_) => CheckoutScreen(state: widget.state)),
      (route) => route.isFirst,
    );
  }

  void _afterAuth({bool guest = false}) {
    if (!mounted) return;
    if (widget.checkoutGate) {
      _goCheckout(guest: guest);
      return;
    }
    Navigator.pop(context);
  }

  @override
  Widget build(BuildContext context) {
    final state = widget.state;
    final t = state.strings.t;
    return SitePage(
      body: Column(
        children: [
          SiteHeader(state: state, showMenuTools: false, onCart: () => openCart(context, state)),
          Expanded(
            child: ListView(
              padding: const EdgeInsets.fromLTRB(16, 24, 16, 24),
              children: [
                Center(
                  child: ConstrainedBox(
                    constraints: const BoxConstraints(maxWidth: 420),
                    child: Container(
                      padding: const EdgeInsets.all(20),
                      decoration: BoxDecoration(color: Colors.white, borderRadius: BorderRadius.circular(16), boxShadow: const [BoxShadow(color: Color(0x14000000), blurRadius: 16)]),
                      child: _authForm(t),
                    ),
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _authForm(String Function(String) t) {
    return Column(
      children: [
        Text(t('account'), style: const TextStyle(fontSize: 22, fontWeight: FontWeight.w600, color: heading)),
        const SizedBox(height: 6),
        Text(widget.checkoutGate ? t('choose_account') : t('choose_account_home'), textAlign: TextAlign.center, style: const TextStyle(color: paragraph, fontSize: 13)),
        const SizedBox(height: 16),
        Row(
          children: [
            Expanded(child: _ModeButton(label: t('sign_in'), selected: !signup, onTap: () => setState(() => signup = false))),
            const SizedBox(width: 8),
            Expanded(child: _ModeButton(label: t('sign_up'), selected: signup, onTap: () => setState(() => signup = true))),
          ],
        ),
        const SizedBox(height: 16),
        Align(alignment: Alignment.centerLeft, child: Text(t('whatsapp'), style: const TextStyle(fontWeight: FontWeight.w500, color: heading))),
        const SizedBox(height: 6),
        Row(
          children: [
            Container(
              width: 100,
              height: 52,
              alignment: Alignment.center,
              decoration: BoxDecoration(border: Border.all(color: const Color(0xFFD9DBE9)), borderRadius: BorderRadius.circular(8)),
              child: const Text('+994', style: TextStyle(color: heading)),
            ),
            const SizedBox(width: 8),
            Expanded(child: TextField(controller: phone, keyboardType: TextInputType.phone, decoration: siteField('50xxxxxxx'))),
          ],
        ),
        const SizedBox(height: 12),
        TextField(controller: pin, obscureText: true, keyboardType: TextInputType.number, maxLength: 4, decoration: siteField(t('pin'))),
        if (signup) TextField(controller: pinAgain, obscureText: true, keyboardType: TextInputType.number, maxLength: 4, decoration: siteField(t('pin_again'))),
        if (error != null) Text(error!, style: const TextStyle(color: Colors.red)),
        const SizedBox(height: 8),
        SizedBox(
          width: double.infinity,
          child: FilledButton(
            style: FilledButton.styleFrom(backgroundColor: brand, minimumSize: const Size.fromHeight(48), shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(24))),
            onPressed: loading
                ? null
                : () async {
                    final enteredPin = pin.text.replaceAll(RegExp(r'\D'), '');
                    if (enteredPin.length != 4) {
                      setState(() => error = t('enter_redeem_pin'));
                      return;
                    }
                    if (signup && enteredPin != pinAgain.text.replaceAll(RegExp(r'\D'), '')) {
                      setState(() => error = t('pin_mismatch'));
                      return;
                    }
                    setState(() {
                      loading = true;
                      error = null;
                    });
                    try {
                      if (signup) {
                        await widget.state.signUp(fullPhone, enteredPin, pinAgain.text.replaceAll(RegExp(r'\D'), ''));
                      } else {
                        await widget.state.signIn(fullPhone, enteredPin);
                      }
                      if (!mounted) return;
                      _afterAuth();
                    } catch (e) {
                      setState(() => error = e.toString());
                    } finally {
                      if (mounted) setState(() => loading = false);
                    }
                  },
            child: Text(signup ? t('sign_up') : t('sign_in')),
          ),
        ),
        if (widget.checkoutGate) ...[
          const SizedBox(height: 10),
          SizedBox(
            width: double.infinity,
            child: OutlinedButton(
              style: OutlinedButton.styleFrom(minimumSize: const Size.fromHeight(48), shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(24)), foregroundColor: heading),
              onPressed: () => _afterAuth(guest: true),
              child: Text(t('guest')),
            ),
          ),
        ],
      ],
    );
  }
}

class _ModeButton extends StatelessWidget {
  const _ModeButton({required this.label, required this.selected, required this.onTap});

  final String label;
  final bool selected;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return SizedBox(
      height: 44,
      child: selected
          ? FilledButton(style: FilledButton.styleFrom(backgroundColor: brand, shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(24))), onPressed: onTap, child: Text(label))
          : OutlinedButton(style: OutlinedButton.styleFrom(foregroundColor: heading, shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(24))), onPressed: onTap, child: Text(label)),
    );
  }
}

String buildPhone(String country, String local) {
  var digits = local.replaceAll(RegExp(r'\D'), '');
  if (digits.startsWith('0')) digits = digits.substring(1);
  return '$country$digits';
}

class CheckoutScreen extends StatefulWidget {
  const CheckoutScreen({super.key, required this.state});

  final AppState state;

  @override
  State<CheckoutScreen> createState() => _CheckoutScreenState();
}

class _CheckoutScreenState extends State<CheckoutScreen> {
  String country = '+994';
  final phone = TextEditingController();
  final location = TextEditingController();
  final redeemPin = TextEditingController();
  String pickup = 'pickup_myself';
  bool campaignRedeem = false;
  bool cashbackUse = false;
  bool loading = false;
  String? error;
  Map<String, dynamic>? campaign;
  Map<String, dynamic>? cashback;

  @override
  void initState() {
    super.initState();
    _refreshPromos();
  }

  String get phoneValue => widget.state.signedIn ? widget.state.whatsapp : buildPhone(country, phone.text);

  Future<void> _refreshPromos() async {
    final value = phoneValue;
    if (value.replaceAll(RegExp(r'\D'), '').length < 9) return;
    campaign = await widget.state.campaignProgress(value);
    if (campaign != null && campaign!['campaign_id'] == null) campaign = null;
    cashback = await widget.state.cashbackProgress(value);
    if (cashback != null && cashback!['cashback_id'] == null) cashback = null;
    campaignRedeem = campaign != null &&
        asInt(campaign!['rewards_available']) > 0 &&
        campaign!['is_completed'] != true &&
        widget.state.cartHasCampaignItem(campaign);
    if (mounted) setState(() {});
  }

  Future<void> _useLocation() async {
    final permission = await Geolocator.requestPermission();
    if (permission == LocationPermission.denied || permission == LocationPermission.deniedForever) {
      setState(() => error = widget.state.strings.t('location_required'));
      return;
    }
    final position = await Geolocator.getCurrentPosition();
    location.text = 'https://www.google.com/maps?q=${position.latitude},${position.longitude}';
    setState(() {});
  }

  @override
  Widget build(BuildContext context) {
    final state = widget.state;
    final t = state.strings.t;
    final online = state.orderMode == 'online';
    final free = online && state.deliveryIsFree(location.text);
    final delivery = online && pickup == 'pay_for_pickup_cost_now' && !free ? state.deliveryCost(location.text) : 0.0;
    final needsPin = (campaignRedeem && campaign != null) || (cashbackUse && cashback?['can_redeem'] == true);

    return SitePage(
      backgroundColor: const Color(0xFFF7F7FC),
      body: Column(
        children: [
          SiteHeader(
            state: state,
            showMenuTools: false,
            showBack: false,
            onCart: () => openCart(context, state),
          ),
          Expanded(
            child: ListView(
              padding: const EdgeInsets.all(16),
              children: [
                Align(
                  alignment: Alignment.centerLeft,
                  child: TextButton.icon(
                    onPressed: () => Navigator.pop(context),
                    icon: const Icon(Icons.arrow_back, size: 16, color: brand),
                    label: Text(t('menu'), style: const TextStyle(color: brand)),
                  ),
                ),
                _CheckoutCard(
                  title: t('whatsapp'),
                  child: state.signedIn
                      ? Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(state.whatsapp, style: const TextStyle(fontSize: 16, color: heading)),
                            Text('${t('signed_in_as')} ${state.whatsapp}', style: const TextStyle(fontSize: 12, color: paragraph)),
                          ],
                        )
                      : Row(
                          children: [
                            SizedBox(
                              width: 110,
                              child: DropdownButtonFormField<String>(
                                initialValue: country,
                                decoration: siteField(''),
                                items: const [
                                  DropdownMenuItem(value: '+994', child: Text('+994')),
                                  DropdownMenuItem(value: '+90', child: Text('+90')),
                                  DropdownMenuItem(value: '+7', child: Text('+7')),
                                  DropdownMenuItem(value: '+1', child: Text('+1')),
                                ],
                                onChanged: (value) => setState(() => country = value ?? '+994'),
                              ),
                            ),
                            const SizedBox(width: 8),
                            Expanded(
                              child: TextField(
                                controller: phone,
                                keyboardType: TextInputType.phone,
                                decoration: siteField(t('whatsapp')),
                                onChanged: (_) => _refreshPromos(),
                              ),
                            ),
                          ],
                        ),
                ),
                if (online)
                  _CheckoutCard(
                    title: t('location'),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        TextField(controller: location, decoration: siteField(t('location')), onChanged: (_) => setState(() {})),
                        TextButton(onPressed: _useLocation, child: Text(t('use_location'), style: const TextStyle(color: brand))),
                        if (free)
                          Text(t('free_delivery'), style: const TextStyle(color: brand, fontWeight: FontWeight.w600))
                        else ...[
                          _PickupChoice(label: t('pickup_myself'), selected: pickup == 'pickup_myself', onTap: () => setState(() => pickup = 'pickup_myself')),
                          _PickupChoice(label: t('pay_to_driver'), selected: pickup == 'pay_to_driver', onTap: () => setState(() => pickup = 'pay_to_driver')),
                          _PickupChoice(
                            label: '${t('pay_now')} (${state.money(state.deliveryCost(location.text))})',
                            selected: pickup == 'pay_for_pickup_cost_now',
                            onTap: () => setState(() => pickup = 'pay_for_pickup_cost_now'),
                          ),
                        ],
                      ],
                    ),
                  ),
                if (campaign != null && state.cartHasCampaignItem(campaign))
                  _CheckoutCard(
                    title: t('campaign'),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(campaign!['campaign_name']?.toString() ?? '', style: const TextStyle(color: heading, fontWeight: FontWeight.w600)),
                        const SizedBox(height: 10),
                        CampaignStampProgress(
                          current: asInt(campaign!['current_progress']),
                          total: asInt(campaign!['required_purchases']),
                        ),
                        if (asInt(campaign!['rewards_available']) > 0 && campaign!['is_completed'] != true)
                          SwitchListTile(
                            contentPadding: EdgeInsets.zero,
                            value: campaignRedeem,
                            title: Text(t('redeem_campaign')),
                            onChanged: (value) => setState(() => campaignRedeem = value),
                          ),
                      ],
                    ),
                  ),
                if (cashback != null && cashback!['can_redeem'] == true)
                  _CheckoutCard(
                    title: t('cashback'),
                    child: SwitchListTile(
                      contentPadding: EdgeInsets.zero,
                      value: cashbackUse,
                      title: Text('${t('use_cashback')} (${state.money(asDouble(cashback!['balance']))})'),
                      onChanged: (value) => setState(() => cashbackUse = value),
                    ),
                  ),
                if (needsPin)
                  _CheckoutCard(
                    title: t('redeem_pin'),
                    child: TextField(controller: redeemPin, obscureText: true, maxLength: 4, keyboardType: TextInputType.number, decoration: siteField(t('redeem_pin'))),
                  ),
                _CheckoutCard(
                  title: t('total'),
                  child: Column(
                    children: [
                      _TotalRow(label: t('subtotal'), value: state.money(state.subtotal)),
                      if (online) _TotalRow(label: t('delivery'), value: state.money(delivery)),
                      _TotalRow(label: t('total'), value: state.money(state.subtotal + delivery)),
                    ],
                  ),
                ),
                if (error != null) Text(error!, style: const TextStyle(color: Colors.red)),
                FilledButton(
                  style: FilledButton.styleFrom(backgroundColor: brand, minimumSize: const Size.fromHeight(48), shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(24))),
                  onPressed: loading
                      ? null
                      : () async {
                          if (phoneValue.replaceAll(RegExp(r'\D'), '').length < 9) {
                            setState(() => error = t('phone_required'));
                            return;
                          }
                          if (online && location.text.trim().isEmpty) {
                            setState(() => error = t('location_required'));
                            return;
                          }
                          setState(() {
                            loading = true;
                            error = null;
                          });
                          try {
                            final order = await state.placeOrder(
                              phone: phoneValue,
                              locationUrl: location.text.trim(),
                              pickupOption: pickup,
                              campaignRedeem: campaignRedeem,
                              cashbackRedeem: cashbackUse,
                              redeemPin: needsPin ? redeemPin.text : '',
                            );
                            if (!context.mounted) return;
                            final orderId = asInt(order['id']);
                            if (orderId <= 0) {
                              setState(() => error = t('order_status_missing'));
                              return;
                            }
                            Navigator.pushAndRemoveUntil(
                              context,
                              MaterialPageRoute(builder: (_) => OrderScreen(state: state, orderId: orderId)),
                              (route) => route.isFirst,
                            );
                          } catch (e) {
                            setState(() => error = e.toString());
                          } finally {
                            if (mounted) setState(() => loading = false);
                          }
                        },
                  child: Text(t('place_order')),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

class _CheckoutCard extends StatelessWidget {
  const _CheckoutCard({required this.title, required this.child});

  final String title;
  final Widget child;

  @override
  Widget build(BuildContext context) {
    return Container(
      margin: const EdgeInsets.only(bottom: 14),
      decoration: BoxDecoration(color: Colors.white, borderRadius: BorderRadius.circular(16), boxShadow: const [BoxShadow(color: Color(0x0F000000), blurRadius: 12)]),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Padding(
            padding: const EdgeInsets.all(16),
            child: Text(title, style: const TextStyle(fontWeight: FontWeight.w500, color: heading)),
          ),
          const Divider(height: 1, color: Color(0xFFF3F4F6)),
          Padding(padding: const EdgeInsets.all(16), child: child),
        ],
      ),
    );
  }
}

class _TotalRow extends StatelessWidget {
  const _TotalRow({required this.label, required this.value});

  final String label;
  final String value;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 8),
      child: Row(
        children: [
          Text(label, style: const TextStyle(color: heading)),
          const Spacer(),
          Text(value, style: const TextStyle(fontWeight: FontWeight.w600, color: heading)),
        ],
      ),
    );
  }
}

class _PickupChoice extends StatelessWidget {
  const _PickupChoice({required this.label, required this.selected, required this.onTap});

  final String label;
  final bool selected;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return ListTile(
      contentPadding: EdgeInsets.zero,
      leading: Icon(selected ? Icons.radio_button_checked : Icons.radio_button_off, color: selected ? brand : Colors.grey),
      title: Text(label, style: const TextStyle(color: heading)),
      onTap: onTap,
    );
  }
}

class TrackScreen extends StatefulWidget {
  const TrackScreen({super.key, required this.state});

  final AppState state;

  @override
  State<TrackScreen> createState() => _TrackScreenState();
}

class _TrackScreenState extends State<TrackScreen> {
  final phone = TextEditingController();
  List<Map<String, dynamic>> orders = [];
  String? error;
  bool loading = false;

  @override
  void initState() {
    super.initState();
    if (widget.state.signedIn) {
      phone.text = widget.state.whatsapp;
      _load();
    }
  }

  Future<void> _load() async {
    setState(() {
      loading = true;
      error = null;
    });
    try {
      orders = await widget.state.track(phone.text.trim());
    } catch (e) {
      error = e.toString();
    } finally {
      if (mounted) setState(() => loading = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final t = widget.state.strings.t;
    const finished = {13, 16, 19, 22};
    final active = orders.where((order) => !finished.contains(asInt(order['status']))).toList();
    final past = orders.where((order) => finished.contains(asInt(order['status']))).toList();
    return SitePage(
      body: Column(
        children: [
          SiteHeader(state: widget.state, showMenuTools: false, onCart: () => openCart(context, widget.state)),
          Expanded(
            child: ListView(
              padding: const EdgeInsets.all(16),
              children: [
                Text(t('track'), style: const TextStyle(fontSize: 22, fontWeight: FontWeight.w700, color: brand)),
                const SizedBox(height: 12),
                if (widget.state.lastOrderId != null) ...[
                  FilledButton(
                    style: FilledButton.styleFrom(backgroundColor: brand, shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(24))),
                    onPressed: () => Navigator.push(
                      context,
                      MaterialPageRoute(builder: (_) => OrderScreen(state: widget.state, orderId: widget.state.lastOrderId!)),
                    ),
                    child: Text(t('view_latest_order')),
                  ),
                  const SizedBox(height: 12),
                ],
                TextField(controller: phone, decoration: siteField(t('whatsapp'))),
                const SizedBox(height: 8),
                FilledButton(
                  style: FilledButton.styleFrom(backgroundColor: brand, shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(24))),
                  onPressed: loading ? null : _load,
                  child: Text(t('track')),
                ),
                if (error != null) Text(error!, style: const TextStyle(color: Colors.red)),
                const SizedBox(height: 16),
                Text(t('active_orders'), style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w600, color: heading)),
                for (final order in active) _orderTile(order),
                const SizedBox(height: 12),
                Text(t('past_orders'), style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w600, color: heading)),
                for (final order in past) _orderTile(order),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _orderTile(Map<String, dynamic> order) {
    return ListTile(
      contentPadding: EdgeInsets.zero,
      title: Text('#${order['order_serial_no'] ?? order['id']}', style: const TextStyle(color: heading, fontWeight: FontWeight.w500)),
      subtitle: Text('${order['order_datetime'] ?? ''} · ${order['total_currency_price'] ?? ''}'),
      onTap: () => Navigator.push(context, MaterialPageRoute(builder: (_) => OrderScreen(state: widget.state, orderId: asInt(order['id'])))),
    );
  }
}

class OrderScreen extends StatefulWidget {
  const OrderScreen({super.key, required this.state, required this.orderId});

  final AppState state;
  final int orderId;

  @override
  State<OrderScreen> createState() => _OrderScreenState();
}

class _OrderScreenState extends State<OrderScreen> {
  Map<String, dynamic>? order;
  String? error;
  bool loading = true;
  int? _previousStatus;
  int? _previousDriverId;

  static const _finishedStatuses = {13, 16, 19, 22};

  @override
  void initState() {
    super.initState();
    _load(initial: true);
    Future<void>.delayed(const Duration(seconds: 30), _poll);
  }

  Future<void> _poll() async {
    while (mounted) {
      await Future<void>.delayed(const Duration(seconds: 30));
      if (!mounted) return;
      final status = asInt(order?['status']);
      if (_finishedStatuses.contains(status)) return;
      await _load();
    }
  }

  Future<void> _load({bool initial = false}) async {
    setState(() {
      loading = order == null;
      error = null;
    });
    try {
      final next = await widget.state.orderShow(widget.orderId);
      if (!initial) {
        _onOrderUpdated(next);
      } else {
        _previousStatus = asInt(next['status']);
        final driver = asInt(next['driver_id']);
        _previousDriverId = driver > 0 ? driver : null;
      }
      order = next;
    } catch (e) {
      error = e.toString();
    } finally {
      if (mounted) setState(() => loading = false);
    }
  }

  void _onOrderUpdated(Map<String, dynamic> next) {
    final t = widget.state.strings.t;
    final status = asInt(next['status']);
    final driverId = asInt(next['driver_id']);
    final serial = next['order_serial_no']?.toString() ?? '${next['id']}';

    if (_previousStatus != null && status == 8 && _previousStatus != 8) {
      CustomerPush.instance.notifyOrderUpdate(
        title: t('order_ready_notification_title'),
        body: t('order_ready_notification_body').replaceAll('{order}', serial),
      );
    }

    if (driverId > 0 && (_previousDriverId == null || _previousDriverId == 0)) {
      CustomerPush.instance.notifyOrderUpdate(
        title: t('driver_assigned_notification_title'),
        body: t('driver_assigned_notification_body').replaceAll('{order}', serial),
      );
    }

    _previousStatus = status;
    _previousDriverId = driverId > 0 ? driverId : _previousDriverId;
  }

  void _openRestaurantWhatsApp(Map<String, dynamic> data) {
    final t = widget.state.strings.t;
    final branch = asMap(data['branch']);
    final items = orderItemRows(data['order_items']);
    final link = restaurantWhatsAppUrl(
      branchPhone: branch['phone']?.toString() ?? '',
      orderSerial: data['order_serial_no']?.toString() ?? '',
      branchName: branch['name']?.toString() ?? '',
      messageIntro: t('whatsapp_order_intro'),
      items: items,
      totalLabel: t('total'),
      totalFormatted: data['total_currency_price']?.toString() ?? widget.state.money(asDouble(data['total'])),
      locationUrl: data['location_url']?.toString(),
      deliveryLocationLabel: t('delivery_location'),
    );
    if (link == null) return;
    openExternal(link);
  }

  void _openDriverWhatsApp(Map<String, dynamic> data) {
    final link = driverWhatsAppUrl(data['driver_whatsapp']?.toString());
    if (link == null) return;
    openExternal(link);
  }

  @override
  Widget build(BuildContext context) {
    final t = widget.state.strings.t;
    final data = order;
    final items = asResourceList(data?['order_items']).whereType<Map>().toList();
    return SitePage(
      body: Column(
        children: [
          SiteHeader(state: widget.state, showMenuTools: false, onCart: () => openCart(context, widget.state)),
          Expanded(
            child: data == null
                ? Center(
                    child: loading
                        ? const CircularProgressIndicator(color: brand)
                        : Padding(
                            padding: const EdgeInsets.all(24),
                            child: Column(
                              mainAxisSize: MainAxisSize.min,
                              children: [
                                Text(error ?? t('order_status_missing'), textAlign: TextAlign.center),
                                const SizedBox(height: 12),
                                FilledButton(onPressed: _load, child: Text(t('retry'))),
                              ],
                            ),
                          ),
                  )
                : RefreshIndicator(
                    color: brand,
                    onRefresh: () => _load(),
                    child: ListView(
                      padding: const EdgeInsets.all(16),
                      children: [
                        Container(
                          padding: const EdgeInsets.all(16),
                          decoration: BoxDecoration(
                            color: Colors.white,
                            borderRadius: BorderRadius.circular(16),
                            boxShadow: const [BoxShadow(color: Color(0x0F000000), blurRadius: 12)],
                          ),
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.stretch,
                            children: [
                              RichText(
                                text: TextSpan(
                                  style: const TextStyle(fontSize: 14, color: heading),
                                  children: [
                                    TextSpan(text: '${t('order_id')}: '),
                                    TextSpan(
                                      text: '#${data['order_serial_no'] ?? data['id']}',
                                      style: const TextStyle(color: brand, fontWeight: FontWeight.w600),
                                    ),
                                  ],
                                ),
                              ),
                              if ((data['order_datetime'] ?? '').toString().isNotEmpty)
                                Padding(
                                  padding: const EdgeInsets.only(top: 4),
                                  child: Text(data['order_datetime'].toString(), style: const TextStyle(fontSize: 12, color: paragraph)),
                                ),
                              if ((data['whatsapp_number'] ?? '').toString().isNotEmpty) ...[
                                const SizedBox(height: 8),
                                Text('${t('whatsapp')}: ${data['whatsapp_number']}', style: const TextStyle(fontSize: 13, color: heading)),
                              ],
                              const SizedBox(height: 16),
                              OrderStatusPanel(
                                order: data,
                                setting: widget.state.setting,
                                t: t,
                              ),
                              OrderDriverCard(
                                order: data,
                                t: t,
                                onDriverWhatsApp: () => _openDriverWhatsApp(data),
                              ),
                              const SizedBox(height: 8),
                              Align(
                                alignment: Alignment.centerRight,
                                child: TextButton.icon(
                                  onPressed: loading ? null : () => _load(),
                                  icon: const Icon(Icons.refresh, size: 18, color: brand),
                                  label: Text(t('refresh_status'), style: const TextStyle(color: brand)),
                                ),
                              ),
                              OrderBranchActions(
                                branch: asMap(data['branch']),
                                t: t,
                                showActions: !_finishedStatuses.contains(asInt(data['status'])),
                                onRestaurantWhatsApp: () => _openRestaurantWhatsApp(data),
                              ),
                              if ((data['reason'] ?? '').toString().isNotEmpty && asInt(data['status']) == 19) ...[
                                const SizedBox(height: 12),
                                Text('${t('status')}: ${data['reason']}', style: const TextStyle(fontSize: 13, color: heading)),
                              ],
                            ],
                          ),
                        ),
                        const SizedBox(height: 14),
                        Container(
                          padding: const EdgeInsets.all(16),
                          decoration: BoxDecoration(
                            color: Colors.white,
                            borderRadius: BorderRadius.circular(16),
                            boxShadow: const [BoxShadow(color: Color(0x0F000000), blurRadius: 12)],
                          ),
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(t('order_details'), style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w600, color: heading)),
                              const SizedBox(height: 8),
                              for (final item in items)
                                Padding(
                                  padding: const EdgeInsets.only(bottom: 12),
                                  child: Row(
                                    crossAxisAlignment: CrossAxisAlignment.start,
                                    children: [
                                      Stack(
                                        clipBehavior: Clip.none,
                                        children: [
                                          SiteImage(url: item['item_image']?.toString(), width: 56, height: 56, radius: 8),
                                          Positioned(
                                            top: -6,
                                            left: -6,
                                            child: Container(
                                              width: 22,
                                              height: 22,
                                              alignment: Alignment.center,
                                              decoration: const BoxDecoration(color: heading, shape: BoxShape.circle),
                                              child: Text('${item['quantity'] ?? ''}', style: const TextStyle(color: Colors.white, fontSize: 11)),
                                            ),
                                          ),
                                        ],
                                      ),
                                      const SizedBox(width: 10),
                                      Expanded(
                                        child: Column(
                                          crossAxisAlignment: CrossAxisAlignment.start,
                                          children: [
                                            Text(item['item_name']?.toString() ?? '', style: const TextStyle(fontWeight: FontWeight.w500, color: heading)),
                                            Text(item['total_currency_price']?.toString() ?? '', style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w600, color: heading)),
                                          ],
                                        ),
                                      ),
                                    ],
                                  ),
                                ),
                              const Divider(height: 24, color: line),
                              Row(
                                children: [
                                  Text(t('total'), style: const TextStyle(fontWeight: FontWeight.w600, color: heading)),
                                  const Spacer(),
                                  Text(
                                    data['total_currency_price']?.toString() ?? widget.state.money(asDouble(data['total'])),
                                    style: const TextStyle(fontWeight: FontWeight.w700, color: heading),
                                  ),
                                ],
                              ),
                            ],
                          ),
                        ),
                      ],
                    ),
                  ),
          ),
        ],
      ),
    );
  }

}
