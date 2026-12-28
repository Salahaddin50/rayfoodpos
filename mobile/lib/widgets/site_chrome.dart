import 'dart:math' as math;

import 'package:flutter/material.dart';
import 'package:url_launcher/url_launcher.dart';

import '../api/api_client.dart';
import '../screens/notifications_screen.dart';
import '../state/app_state.dart';

const brand = Color(0xFF1772FF);
const brandLight = Color(0xFFDCEAFF);
const heading = Color(0xFF1F1F39);
const paragraph = Color(0xFF6E7191);
const chip = Color(0xFFEFF0F6);
const surface = Color(0xFFF7F7FC);
const line = Color(0xFFEFF0F6);

class SitePage extends StatelessWidget {
  const SitePage({super.key, required this.body, this.backgroundColor = Colors.white});

  final Widget body;
  final Color backgroundColor;

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: backgroundColor,
      body: SafeArea(
        top: false,
        child: body,
      ),
    );
  }
}

class SiteImage extends StatelessWidget {
  const SiteImage({super.key, required this.url, this.width, this.height, this.radius = 8, this.fit = BoxFit.cover});

  final String? url;
  final double? width;
  final double? height;
  final double radius;
  final BoxFit fit;

  @override
  Widget build(BuildContext context) {
    final fallback = Container(
      width: width,
      height: height,
      color: surface,
      alignment: Alignment.center,
      child: const Icon(Icons.restaurant, color: brand),
    );
    if (url == null || url!.isEmpty) return ClipRRect(borderRadius: BorderRadius.circular(radius), child: fallback);
    return ClipRRect(
      borderRadius: BorderRadius.circular(radius),
      child: Image.network(
        url!,
        width: width,
        height: height,
        fit: fit,
        webHtmlElementStrategy: WebHtmlElementStrategy.prefer,
        errorBuilder: (_, __, ___) => fallback,
      ),
    );
  }
}

class SiteHeader extends StatelessWidget {
  const SiteHeader({
    super.key,
    required this.state,
    required this.onCart,
    this.showMenuTools = true,
    this.showBack,
    this.onBranch,
    this.onCashback,
    this.onCampaign,
    this.onFollow,
    this.showLanguage = false,
  });

  final AppState state;
  final VoidCallback onCart;
  final bool showMenuTools;
  final bool showLanguage;
  final bool? showBack;
  final VoidCallback? onBranch;
  final VoidCallback? onCashback;
  final VoidCallback? onCampaign;
  final VoidCallback? onFollow;

  @override
  Widget build(BuildContext context) {
    final t = state.strings.t;
    final route = ModalRoute.of(context);
    final canLeave = showBack ?? (route != null && !route.isFirst);
    // Same logo width on every screen (website mobile w-28 ≈ 112 logical px).
    const logoWidth = 112.0;

    return Material(
      color: Colors.white,
      elevation: 1,
      shadowColor: Colors.black12,
      clipBehavior: Clip.hardEdge,
      child: SafeArea(
        bottom: false,
        child: Padding(
          padding: const EdgeInsets.fromLTRB(8, 6, 8, 10),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              LayoutBuilder(
                builder: (context, constraints) {
                  final gap = 8.0;
                  final actionCount = (showLanguage ? 1 : 0) + 2;
                  final reservedForActions = actionCount * 56.0 + (actionCount - 1) * gap;
                  final logoW = math.min(
                    logoWidth,
                    math.max(64.0, constraints.maxWidth - reservedForActions - 8),
                  );

                  final actions = Row(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      if (showLanguage) ...[
                        _HeaderLanguagePicker(state: state, languageImage: _languageImage),
                        SizedBox(width: gap),
                      ],
                      _NotificationBell(state: state),
                      SizedBox(width: gap),
                      _HeaderCartButton(state: state, onCart: onCart, compact: false),
                    ],
                  );

                  return Row(
                    crossAxisAlignment: CrossAxisAlignment.center,
                    children: [
                      Expanded(
                        child: Align(
                          alignment: Alignment.centerLeft,
                          child: GestureDetector(
                            onTap: () {
                              if (canLeave) {
                                Navigator.pop(context);
                              } else {
                                Navigator.of(context).popUntil((r) => r.isFirst);
                              }
                            },
                            child: Image.asset(
                              'assets/logo.png',
                              width: logoW,
                              fit: BoxFit.contain,
                              alignment: Alignment.centerLeft,
                            ),
                          ),
                        ),
                      ),
                      FittedBox(
                        fit: BoxFit.scaleDown,
                        alignment: Alignment.centerRight,
                        child: actions,
                      ),
                    ],
                  );
                },
              ),
              if (canLeave)
                Padding(
                  padding: const EdgeInsets.only(top: 2),
                  child: Align(
                    alignment: Alignment.centerLeft,
                    child: TextButton.icon(
                      onPressed: () => Navigator.pop(context),
                      style: TextButton.styleFrom(
                        foregroundColor: heading,
                        padding: const EdgeInsets.fromLTRB(4, 0, 8, 0),
                        minimumSize: Size.zero,
                        tapTargetSize: MaterialTapTargetSize.shrinkWrap,
                        visualDensity: VisualDensity.compact,
                      ),
                      icon: const Icon(Icons.arrow_back, size: 18),
                      label: Text(t('back'), style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w500)),
                    ),
                  ),
                ),
              if (showMenuTools && onBranch != null && state.orderMode == 'online' && state.currentBranch != null)
                Padding(
                  padding: const EdgeInsets.only(top: 2),
                  child: PopupMenuButton<int>(
                    onSelected: (id) async {
                      state.startOnline(id);
                      await state.loadMenu();
                    },
                    itemBuilder: (context) => [
                      for (final branch in state.branches)
                        PopupMenuItem(
                          value: asInt(branch['id']),
                          child: Text(branch['name']?.toString() ?? '', style: const TextStyle(color: heading)),
                        ),
                    ],
                    child: Container(
                      padding: const EdgeInsets.fromLTRB(8, 2, 10, 2),
                      decoration: BoxDecoration(color: surface, borderRadius: BorderRadius.circular(20)),
                      child: Row(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          const Icon(Icons.location_on, size: 12, color: brand),
                          const SizedBox(width: 4),
                          Text(state.currentBranch!['name']?.toString() ?? '', style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w500, color: heading)),
                          const Icon(Icons.keyboard_arrow_down, size: 14, color: paragraph),
                        ],
                      ),
                    ),
                  ),
                ),
              if (showMenuTools && state.orderMode == 'table' && state.table != null)
                Padding(
                  padding: const EdgeInsets.only(top: 6),
                  child: Text(
                    '${state.table!['branch_name'] ?? ''} · ${state.table!['name'] ?? ''}',
                    style: const TextStyle(fontSize: 12, color: paragraph),
                  ),
                ),
              if (showMenuTools)
                Padding(
                  padding: const EdgeInsets.only(top: 12),
                  child: SingleChildScrollView(
                    scrollDirection: Axis.horizontal,
                    child: Row(
                      children: [
                        PromoBanner(
                          title: t('cashback_banner'),
                          subtitle: t('cashback_banner_sub'),
                          icon: Icons.account_balance_wallet,
                          colors: const [Color(0xFFCD7B27), Color(0xFFE9AE5C)],
                          onTap: onCashback ?? () {},
                        ),
                        PromoBanner(
                          title: t('campaign_banner'),
                          subtitle: t('campaign_banner_sub'),
                          icon: Icons.card_giftcard,
                          colors: const [Color(0xFF171B38), Color(0xFF262856)],
                          onTap: onCampaign ?? () {},
                        ),
                        PromoBanner(
                          title: t('follow_banner'),
                          subtitle: t('follow_banner_sub'),
                          icon: Icons.my_location,
                          colors: const [Color(0xFF0F6E8C), Color(0xFF1AA3C4)],
                          onTap: onFollow ?? () {},
                        ),
                      ],
                    ),
                  ),
                ),
            ],
          ),
        ),
      ),
    );
  }

  String? _languageImage(String code) {
    for (final row in state.languages) {
      if (row['code']?.toString() == code) return row['image']?.toString();
    }
    return null;
  }
}

class _HeaderCartButton extends StatelessWidget {
  const _HeaderCartButton({required this.state, required this.onCart, required this.compact});

  final AppState state;
  final VoidCallback onCart;
  final bool compact;

  @override
  Widget build(BuildContext context) {
    final count = state.cartCount;
    if (compact) {
      return Tooltip(
        message: state.money(state.subtotal),
        child: InkWell(
          onTap: onCart,
          borderRadius: BorderRadius.circular(20),
          child: Container(
            width: 36,
            height: 36,
            decoration: BoxDecoration(color: brand, borderRadius: BorderRadius.circular(20)),
            child: Stack(
              clipBehavior: Clip.none,
              alignment: Alignment.center,
              children: [
                const Icon(Icons.shopping_bag_outlined, size: 18, color: Colors.white),
                if (count > 0)
                  Positioned(
                    right: -2,
                    top: -2,
                    child: Container(
                      constraints: const BoxConstraints(minWidth: 16, minHeight: 16),
                      padding: const EdgeInsets.symmetric(horizontal: 4),
                      decoration: BoxDecoration(color: Colors.white, border: Border.all(color: brand), borderRadius: BorderRadius.circular(10)),
                      alignment: Alignment.center,
                      child: Text(
                        count > 99 ? '99+' : '$count',
                        style: const TextStyle(color: brand, fontSize: 9, fontWeight: FontWeight.w700, height: 1.1),
                      ),
                    ),
                  ),
              ],
            ),
          ),
        ),
      );
    }

    return InkWell(
      onTap: onCart,
      borderRadius: BorderRadius.circular(24),
      child: Container(
        height: 32,
        padding: const EdgeInsets.symmetric(horizontal: 10),
        decoration: BoxDecoration(color: brand, borderRadius: BorderRadius.circular(24)),
        child: Row(
          mainAxisSize: MainAxisSize.min,
          children: [
            const Icon(Icons.shopping_bag_outlined, size: 16, color: Colors.white),
            const SizedBox(width: 6),
            Text(state.money(state.subtotal), style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w600, color: Colors.white)),
            if (count > 0) ...[
              const SizedBox(width: 6),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                decoration: BoxDecoration(color: Colors.white.withValues(alpha: 0.25), borderRadius: BorderRadius.circular(10)),
                child: Text('$count', style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: Colors.white)),
              ),
            ],
          ],
        ),
      ),
    );
  }
}

class _HeaderLanguagePicker extends StatelessWidget {
  const _HeaderLanguagePicker({required this.state, required this.languageImage});

  final AppState state;
  final String? Function(String code) languageImage;

  @override
  Widget build(BuildContext context) {
    return PopupMenuButton<String>(
      tooltip: state.strings.t('language'),
      onSelected: state.setLanguage,
      itemBuilder: (context) => [
        for (final code in const ['az', 'en', 'ru'])
          PopupMenuItem(
            value: code,
            child: Row(
              children: [
                _Flag(url: languageImage(code)),
                const SizedBox(width: 8),
                Text(code.toUpperCase(), style: TextStyle(color: code == state.language ? brand : heading, fontWeight: FontWeight.w500)),
                if (code == state.language) ...[const Spacer(), const Icon(Icons.check, size: 16, color: brand)],
              ],
            ),
          ),
      ],
      child: Container(
        height: 32,
        padding: const EdgeInsets.symmetric(horizontal: 10),
        decoration: BoxDecoration(
          border: Border.all(color: const Color(0xFFE5E7EB)),
          borderRadius: BorderRadius.circular(24),
        ),
        child: Row(
          children: [
            _Flag(url: state.languageImage),
            const SizedBox(width: 6),
            Text(state.language.toUpperCase(), style: const TextStyle(fontWeight: FontWeight.w600, fontSize: 13, color: heading)),
            const Icon(Icons.keyboard_arrow_down, size: 16, color: paragraph),
          ],
        ),
      ),
    );
  }
}

class _NotificationBell extends StatelessWidget {
  const _NotificationBell({required this.state});

  final AppState state;

  @override
  Widget build(BuildContext context) {
    final count = state.unreadNotifications;
    final label = count > 99 ? '99+' : '$count';
    return Tooltip(
      message: state.strings.t('notifications'),
      child: InkWell(
        onTap: () async {
          await Navigator.push(context, MaterialPageRoute(builder: (_) => NotificationsScreen(state: state)));
          await state.refreshUnreadNotifications();
        },
        borderRadius: BorderRadius.circular(24),
        child: SizedBox(
          width: 32,
          height: 32,
          child: Stack(
            clipBehavior: Clip.none,
            children: [
              const Center(child: Icon(Icons.notifications_outlined, color: heading, size: 20)),
              if (count > 0)
                Positioned(
                  right: -2,
                  top: -2,
                  child: Container(
                    constraints: const BoxConstraints(minWidth: 16, minHeight: 16),
                    padding: const EdgeInsets.symmetric(horizontal: 4),
                    decoration: BoxDecoration(color: brand, borderRadius: BorderRadius.circular(10)),
                    alignment: Alignment.center,
                    child: Text(label, style: const TextStyle(color: Colors.white, fontSize: 10, fontWeight: FontWeight.w700, height: 1.1)),
                  ),
                ),
            ],
          ),
        ),
      ),
    );
  }
}

class _Flag extends StatelessWidget {
  const _Flag({this.url});

  final String? url;

  @override
  Widget build(BuildContext context) {
    if (url == null || url!.isEmpty) {
      return const SizedBox(width: 16, height: 16);
    }
    return ClipOval(
      child: Image.network(
        url!,
        width: 16,
        height: 16,
        fit: BoxFit.cover,
        webHtmlElementStrategy: WebHtmlElementStrategy.prefer,
        errorBuilder: (_, __, ___) => const SizedBox(width: 16, height: 16),
      ),
    );
  }
}

class PromoBanner extends StatelessWidget {
  const PromoBanner({
    super.key,
    required this.title,
    required this.subtitle,
    required this.icon,
    required this.colors,
    required this.onTap,
  });

  final String title;
  final String subtitle;
  final IconData icon;
  final List<Color> colors;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return GestureDetector(
      onTap: onTap,
      child: Container(
        height: 56,
        margin: const EdgeInsets.only(right: 12),
        padding: const EdgeInsets.symmetric(horizontal: 12),
        decoration: BoxDecoration(
          gradient: LinearGradient(colors: colors),
          borderRadius: BorderRadius.circular(14),
        ),
        child: Row(
          children: [
            Container(
              width: 38,
              height: 38,
              decoration: BoxDecoration(color: Colors.white24, borderRadius: BorderRadius.circular(10)),
              child: Icon(icon, color: Colors.white, size: 18),
            ),
            const SizedBox(width: 10),
            Column(
              mainAxisAlignment: MainAxisAlignment.center,
              crossAxisAlignment: CrossAxisAlignment.start,
              mainAxisSize: MainAxisSize.min,
              children: [
                Text(title, style: const TextStyle(color: Colors.white, fontWeight: FontWeight.w700, fontSize: 16, height: 1.15)),
                const SizedBox(height: 3),
                Text(subtitle, style: const TextStyle(color: Color(0xD9FFFFFF), fontSize: 13, height: 1.2)),
              ],
            ),
          ],
        ),
      ),
    );
  }
}

InputDecoration siteField(String label) {
  return InputDecoration(
    labelText: label,
    filled: true,
    fillColor: Colors.white,
    contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 14),
    border: OutlineInputBorder(borderRadius: BorderRadius.circular(8), borderSide: const BorderSide(color: Color(0xFFD9DBE9))),
    enabledBorder: OutlineInputBorder(borderRadius: BorderRadius.circular(8), borderSide: const BorderSide(color: Color(0xFFD9DBE9))),
    focusedBorder: OutlineInputBorder(borderRadius: BorderRadius.circular(8), borderSide: const BorderSide(color: brand)),
  );
}

String itemPrice(Map<String, dynamic> item, AppState state) {
  final offers = item['offer'];
  if (offers is List && offers.isNotEmpty && offers.first is Map) {
    return (offers.first as Map)['currency_price']?.toString() ?? state.money(asDouble((offers.first as Map)['convert_price']));
  }
  return item['currency_price']?.toString() ?? state.money(asDouble(item['convert_price']));
}

String? itemOriginalPrice(Map<String, dynamic> item, AppState state) {
  final offers = item['offer'];
  if (offers is List && offers.isNotEmpty) {
    return item['currency_price']?.toString() ?? state.money(asDouble(item['convert_price']));
  }
  return null;
}

Future<void> openExternal(String url) async {
  final uri = Uri.tryParse(url);
  if (uri == null) return;
  await launchUrl(uri, mode: LaunchMode.externalApplication);
}

String? branchMapLink(Map<String, dynamic> branch) {
  final lat = branch['latitude']?.toString() ?? '';
  final lng = branch['longitude']?.toString() ?? '';
  if (lat.isNotEmpty && lng.isNotEmpty) return 'https://www.google.com/maps?q=$lat,$lng';
  final address = branch['address']?.toString() ?? '';
  if (address.isEmpty) return null;
  return 'https://www.google.com/maps/search/?api=1&query=${Uri.encodeComponent(address)}';
}

class BranchDropdown extends StatelessWidget {
  const BranchDropdown({
    super.key,
    required this.state,
    required this.value,
    required this.onChanged,
  });

  final AppState state;
  final int? value;
  final ValueChanged<int> onChanged;

  @override
  Widget build(BuildContext context) {
    final ids = state.branches.map((branch) => asInt(branch['id'])).toList();
    final selected = ids.contains(value) ? value : (ids.isEmpty ? null : ids.first);
    return DropdownButtonFormField<int>(
      initialValue: selected,
      decoration: siteField(state.strings.t('choose_branch')),
      items: [
        for (final branch in state.branches)
          DropdownMenuItem(
            value: asInt(branch['id']),
            child: Text(branch['name']?.toString() ?? '', style: const TextStyle(color: heading)),
          ),
      ],
      onChanged: (id) {
        if (id != null) onChanged(id);
      },
    );
  }
}

class SiteFooter extends StatelessWidget {
  const SiteFooter({super.key, required this.state, this.branchId, this.onTrack, this.onCampaign, this.onCashback});

  final AppState state;
  final int? branchId;
  final VoidCallback? onTrack;
  final VoidCallback? onCampaign;
  final VoidCallback? onCashback;

  Map<String, dynamic>? get selectedBranch {
    final id = branchId ?? state.branchId;
    for (final branch in state.branches) {
      if (asInt(branch['id']) == id) return branch;
    }
    return state.currentBranch;
  }

  @override
  Widget build(BuildContext context) {
    final t = state.strings.t;
    final facebook = state.setting['site_facebook_link']?.toString() ?? '';
    final instagram = state.setting['site_instagram_link']?.toString() ?? '';
    final tiktok = state.setting['site_tiktok_link']?.toString() ?? '';
    final copyright = state.setting['site_copyright']?.toString() ?? "© Rayyan's Corner";
    final message = state.setting['site_our_message']?.toString() ?? '';
    final branch = selectedBranch;
    final mapLink = branch == null ? null : branchMapLink(branch);
    return Material(
      color: Colors.white,
      child: Container(
        width: double.infinity,
        decoration: const BoxDecoration(border: Border(top: BorderSide(color: Color(0xFFD1D5DB)))),
        padding: const EdgeInsets.fromLTRB(16, 14, 16, 16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Wrap(
              spacing: 12,
              runSpacing: 8,
              crossAxisAlignment: WrapCrossAlignment.center,
              children: [
                Text(copyright, style: const TextStyle(fontSize: 13, color: heading)),
                if (facebook.isNotEmpty) _FooterIcon(icon: Icons.facebook, onTap: () => openExternal(facebook)),
                if (instagram.isNotEmpty) _FooterIcon(icon: Icons.camera_alt_outlined, onTap: () => openExternal(instagram)),
                if (tiktok.isNotEmpty) _FooterIcon(icon: Icons.music_note, onTap: () => openExternal(tiktok)),
                if (mapLink != null)
                  _FooterIcon(
                    icon: Icons.location_on,
                    color: brand,
                    tooltip: branch?['name']?.toString() ?? t('map'),
                    onTap: () => openExternal(mapLink),
                  ),
              ],
            ),
            if (message.isNotEmpty) ...[
              const SizedBox(height: 8),
              Text(message, style: const TextStyle(fontSize: 13, color: paragraph)),
            ],
            const SizedBox(height: 8),
            Wrap(
              spacing: 14,
              runSpacing: 6,
              children: [
                if (onTrack != null) _FooterLink(label: t('track'), onTap: onTrack!),
                if (onCampaign != null) _FooterLink(label: t('campaign_banner'), onTap: onCampaign!),
                if (onCashback != null) _FooterLink(label: t('cashback_banner'), onTap: onCashback!),
              ],
            ),
          ],
        ),
      ),
    );
  }
}

class _FooterIcon extends StatelessWidget {
  const _FooterIcon({required this.icon, required this.onTap, this.color = paragraph, this.tooltip});

  final IconData icon;
  final VoidCallback onTap;
  final Color color;
  final String? tooltip;

  @override
  Widget build(BuildContext context) {
    final iconButton = InkWell(
      onTap: onTap,
      borderRadius: BorderRadius.circular(16),
      child: Padding(
        padding: const EdgeInsets.all(4),
        child: Icon(icon, size: 22, color: color),
      ),
    );
    if (tooltip == null || tooltip!.isEmpty) return iconButton;
    return Tooltip(message: tooltip!, child: iconButton);
  }
}

class _FooterLink extends StatelessWidget {
  const _FooterLink({required this.label, required this.onTap});

  final String label;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return GestureDetector(
      onTap: onTap,
      child: Text(label, style: const TextStyle(fontSize: 13, color: paragraph)),
    );
  }
}

class CampaignStampProgress extends StatelessWidget {
  const CampaignStampProgress({
    super.key,
    required this.current,
    required this.total,
    this.size = 22,
  });

  final int current;
  final int total;
  final double size;

  @override
  Widget build(BuildContext context) {
    final stamps = total < 0 ? 0 : total;
    final filled = current < 0 ? 0 : (current > stamps ? stamps : current);
    return Semantics(
      label: '$filled / $stamps',
      child: Wrap(
        spacing: 8,
        runSpacing: 8,
        children: [
          for (var i = 0; i < stamps; i++)
            Container(
              width: size,
              height: size,
              decoration: BoxDecoration(
                shape: BoxShape.circle,
                color: i < filled ? brand : Colors.white,
                border: Border.all(
                  color: i < filled ? brand : const Color(0xFFD9DBE9),
                  width: 2,
                ),
              ),
            ),
        ],
      ),
    );
  }
}
