import 'package:flutter/material.dart';

import '../api/api_client.dart';
import '../utils/order_whatsapp.dart';
import 'site_chrome.dart';

/// Customer order status UI aligned with the website `OrderStatusComponent`.
class OrderStatusPanel extends StatelessWidget {
  const OrderStatusPanel({
    super.key,
    required this.order,
    required this.setting,
    required this.t,
  });

  final Map<String, dynamic> order;
  final Map<String, dynamic> setting;
  final String Function(String) t;

  static const _stepStatuses = [1, 4, 7, 8, 13];

  int get status => asInt(order['status']);

  bool get _terminalBad => {16, 19, 22}.contains(status);

  @override
  Widget build(BuildContext context) {
    if (_terminalBad) {
      return Column(
        children: [
          if (_statusImage != null) ...[
            SiteImage(url: _statusImage, width: 128, height: 128, fit: BoxFit.contain),
            const SizedBox(height: 12),
          ],
          Text(
            t('order_status_terminal').replaceAll('{status}', _statusLabel()),
            textAlign: TextAlign.center,
            style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w600, color: heading),
          ),
        ],
      );
    }

    return Column(
      children: [
        if (status != 13 && !_showDeliveredOnly) ...[
          Text(t('estimated_delivery_time'), textAlign: TextAlign.center, style: const TextStyle(fontSize: 12, color: paragraph)),
          const SizedBox(height: 4),
          Text(
            '${_estimatedRange()} ${t('minutes_short')}',
            textAlign: TextAlign.center,
            style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w600, color: heading),
          ),
          const SizedBox(height: 12),
        ],
        if (status == 13)
          Text(
            t('order_delivered_title'),
            textAlign: TextAlign.center,
            style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w600, color: heading),
          ),
        if (_statusImage != null) ...[
          const SizedBox(height: 8),
          SiteImage(url: _statusImage, width: 128, height: 128, fit: BoxFit.contain),
        ],
        const SizedBox(height: 8),
        Text(_statusMessage(), textAlign: TextAlign.center, style: const TextStyle(fontSize: 12, color: paragraph)),
        const SizedBox(height: 24),
        _StatusTrack(status: status, t: t),
      ],
    );
  }

  bool get _showDeliveredOnly => status == 13;

  String _statusLabel() {
    switch (status) {
      case 16:
        return t('status_canceled');
      case 19:
        return t('status_rejected');
      case 22:
        return t('status_returned');
      default:
        return order['status_name']?.toString() ?? '$status';
    }
  }

  String _statusMessage() {
    switch (status) {
      case 13:
        return t('enjoy_food');
      case 1:
        return t('got_order');
      case 4:
        return t('order_accepted_msg');
      case 7:
        return t('chef_preparing');
      case 8:
        return t('order_ready_for_delivery');
      case 10:
        return t('delivery_on_way');
      default:
        return order['status_name']?.toString() ?? '';
    }
  }

  String _estimatedRange() {
    final base = asInt(order['preparation_time']);
    final prep = base > 0 ? base : 15;
    return '${prep + 10}-${prep + 15}';
  }

  String? get _statusImage {
    String? pick(String key) {
      final value = setting[key]?.toString();
      if (value == null || value.isEmpty) return null;
      return value;
    }

    switch (status) {
      case 16:
        return pick('image_order_canceled');
      case 19:
        return pick('image_order_rejected');
      case 22:
        return pick('image_order_returned');
      case 13:
        return pick('image_order_delivered');
      case 8:
        return pick('image_order_prepared');
      case 7:
        return pick('image_order_preparing');
      case 10:
        return pick('image_order_out_for_delivery');
      case 1:
      case 4:
        return pick('image_order_placed');
      default:
        return pick('image_order_placed');
    }
  }
}

class _StatusTrack extends StatelessWidget {
  const _StatusTrack({required this.status, required this.t});

  final int status;
  final String Function(String) t;

  @override
  Widget build(BuildContext context) {
    const steps = OrderStatusPanel._stepStatuses;
    final labels = [
      t('status_placed'),
      t('status_accept'),
      t('status_preparing'),
      t('status_prepared'),
      t('status_delivered'),
    ];

    return Padding(
      padding: const EdgeInsets.only(bottom: 48),
      child: Stack(
        alignment: Alignment.topCenter,
        children: [
          Positioned(
            top: 9,
            left: 12,
            right: 12,
            child: Container(height: 4, color: brand),
          ),
          Row(
            children: [
              for (var i = 0; i < steps.length; i++)
                Expanded(
                  child: Column(
                    children: [
                      _StepDot(done: status >= steps[i]),
                      const SizedBox(height: 40),
                      Text(labels[i], textAlign: TextAlign.center, style: const TextStyle(fontSize: 10, height: 1.2, color: heading)),
                    ],
                  ),
                ),
            ],
          ),
        ],
      ),
    );
  }
}

class _StepDot extends StatelessWidget {
  const _StepDot({required this.done});

  final bool done;

  @override
  Widget build(BuildContext context) {
    return Container(
      width: 20,
      height: 20,
      decoration: BoxDecoration(
        shape: BoxShape.circle,
        color: done ? brand : Colors.white,
        border: Border.all(color: brand, width: 3),
      ),
      alignment: Alignment.center,
      child: done
          ? const Icon(Icons.check, size: 11, color: Colors.white)
          : null,
    );
  }
}

class OrderBranchActions extends StatelessWidget {
  const OrderBranchActions({
    super.key,
    required this.branch,
    required this.onRestaurantWhatsApp,
    required this.t,
    this.showActions = true,
  });

  final Map<String, dynamic> branch;
  final VoidCallback onRestaurantWhatsApp;
  final String Function(String) t;
  final bool showActions;

  @override
  Widget build(BuildContext context) {
    final name = branch['name']?.toString() ?? '';
    final address = branch['address']?.toString() ?? '';
    final phone = branch['phone']?.toString() ?? '';

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        if (name.isNotEmpty) Text(name, style: const TextStyle(fontWeight: FontWeight.w500, color: heading)),
        const SizedBox(height: 8),
        Row(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            const Icon(Icons.location_on_outlined, size: 16, color: paragraph),
            const SizedBox(width: 6),
            Expanded(child: Text(address, style: const TextStyle(fontSize: 14, height: 1.4, color: heading))),
            if (showActions && phone.isNotEmpty) ...[
              const SizedBox(width: 8),
              _CircleIcon(
                icon: Icons.call,
                color: brandLight,
                iconColor: brand,
                onTap: () => openExternal('tel:$phone'),
              ),
              const SizedBox(width: 6),
              _CircleIcon(
                icon: Icons.chat,
                color: const Color(0xFFDCFCE7),
                iconColor: const Color(0xFF16A34A),
                onTap: onRestaurantWhatsApp,
              ),
            ],
          ],
        ),
      ],
    );
  }
}

class OrderDriverCard extends StatelessWidget {
  const OrderDriverCard({
    super.key,
    required this.order,
    required this.t,
    required this.onDriverWhatsApp,
  });

  final Map<String, dynamic> order;
  final String Function(String) t;
  final VoidCallback onDriverWhatsApp;

  @override
  Widget build(BuildContext context) {
    final driverId = asInt(order['driver_id']);
    if (driverId <= 0) return const SizedBox.shrink();

    final name = order['driver_name']?.toString() ?? '';
    final whatsapp = order['driver_whatsapp']?.toString() ?? '';
    final hasWhatsApp = whatsapp.trim().isNotEmpty;

    return Container(
      margin: const EdgeInsets.only(top: 12),
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(
        color: brandLight.withValues(alpha: 0.35),
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: brand.withValues(alpha: 0.25)),
      ),
      child: Row(
        children: [
          Expanded(
            child: RichText(
              text: TextSpan(
                style: const TextStyle(fontSize: 14, color: heading),
                children: [
                  TextSpan(text: '${t('driver_assigned')}: ', style: const TextStyle(fontWeight: FontWeight.w500)),
                  if (name.isNotEmpty) TextSpan(text: name, style: const TextStyle(fontWeight: FontWeight.w600, color: brand)),
                  if (name.isNotEmpty && hasWhatsApp) const TextSpan(text: ' - '),
                  if (hasWhatsApp)
                    WidgetSpan(
                      alignment: PlaceholderAlignment.baseline,
                      baseline: TextBaseline.alphabetic,
                      child: GestureDetector(
                        onTap: onDriverWhatsApp,
                        child: Text(
                          formatWhatsAppDisplay(whatsapp),
                          style: const TextStyle(fontWeight: FontWeight.w600, color: brand, decoration: TextDecoration.underline),
                        ),
                      ),
                    ),
                ],
              ),
            ),
          ),
          if (hasWhatsApp)
            IconButton(
              onPressed: onDriverWhatsApp,
              icon: const Icon(Icons.open_in_new, color: brand, size: 20),
            ),
        ],
      ),
    );
  }
}

class _CircleIcon extends StatelessWidget {
  const _CircleIcon({
    required this.icon,
    required this.color,
    required this.iconColor,
    required this.onTap,
  });

  final IconData icon;
  final Color color;
  final Color iconColor;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return Material(
      color: color,
      shape: const CircleBorder(),
      child: InkWell(
        customBorder: const CircleBorder(),
        onTap: onTap,
        child: SizedBox(
          width: 36,
          height: 36,
          child: Icon(icon, size: 18, color: iconColor),
        ),
      ),
    );
  }
}