import '../api/api_client.dart';

String formatWhatsAppDisplay(String? number) {
  if (number == null || number.trim().isEmpty) return '';
  var digits = number.replaceAll(RegExp(r'\D'), '');
  if (digits.startsWith('9940')) {
    digits = '994${digits.substring(4)}';
  } else if (digits.startsWith('0')) {
    digits = '994${digits.substring(1)}';
  } else if (!digits.startsWith('994')) {
    digits = '994$digits';
  }
  return '+$digits';
}

String waMeDigits(String? number) {
  return formatWhatsAppDisplay(number).replaceAll('+', '');
}

String normalizeBranchPhone(String? phone) {
  if (phone == null || phone.trim().isEmpty) return '';
  var digits = phone.replaceAll(RegExp(r'[^\d+]'), '').replaceAll('+', '');
  if (digits.startsWith('0')) {
    digits = '994${digits.substring(1)}';
  } else if (!digits.startsWith('994')) {
    digits = '994$digits';
  }
  return digits;
}

String? driverWhatsAppUrl(String? number) {
  final digits = waMeDigits(number);
  if (digits.isEmpty) return null;
  return 'https://wa.me/$digits';
}

String? restaurantWhatsAppUrl({
  required String branchPhone,
  required String orderSerial,
  required String branchName,
  required String messageIntro,
  required List<Map<String, dynamic>> items,
  String? totalLabel,
  String? totalFormatted,
  String? locationUrl,
  String? deliveryLocationLabel,
}) {
  final phone = normalizeBranchPhone(branchPhone);
  if (phone.isEmpty || orderSerial.isEmpty) return null;

  var message = messageIntro
      .replaceAll('{orderNumber}', orderSerial)
      .replaceAll('{branchName}', branchName);

  if (items.isNotEmpty) {
    final buffer = StringBuffer('\n\n');
    for (final item in items) {
      final name = item['item_name']?.toString() ?? '';
      final qty = item['quantity']?.toString() ?? '';
      final price = item['total_currency_price']?.toString() ?? '';
      buffer.writeln('$name x$qty - $price');
    }
    if (totalLabel != null && totalFormatted != null && totalFormatted.isNotEmpty) {
      buffer.writeln('\n$totalLabel: $totalFormatted');
    }
    message += buffer.toString();
  }

  if (locationUrl != null && locationUrl.trim().isNotEmpty) {
    final label = deliveryLocationLabel ?? 'Location';
    message += '\n\n📍 $label: ${locationUrl.trim()}';
  }

  return 'https://wa.me/$phone?text=${Uri.encodeComponent(message)}';
}

List<Map<String, dynamic>> orderItemRows(dynamic value) {
  return asResourceList(value).whereType<Map>().map((row) => Map<String, dynamic>.from(row)).toList();
}