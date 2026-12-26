import 'package:flutter/material.dart';

import '../state/app_state.dart';
import '../widgets/site_chrome.dart';
import 'screens.dart';

class NotificationsScreen extends StatefulWidget {
  const NotificationsScreen({super.key, required this.state});

  final AppState state;

  @override
  State<NotificationsScreen> createState() => _NotificationsScreenState();
}

class _NotificationsScreenState extends State<NotificationsScreen> {
  bool loading = true;
  String? error;
  int? expandedId;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    setState(() {
      loading = true;
      error = null;
    });
    try {
      await widget.state.loadNotifications();
      await widget.state.markNotificationsRead();
    } catch (e) {
      error = e.toString();
    } finally {
      if (mounted) setState(() => loading = false);
    }
  }

  Future<void> _open(Map<String, dynamic> item) async {
    final id = item['id'] is int ? item['id'] as int : int.tryParse('${item['id']}');
    setState(() => expandedId = expandedId == id ? null : id);
    if (id != null) {
      await widget.state.markNotificationsRead(id: id);
    }
  }

  @override
  Widget build(BuildContext context) {
    final state = widget.state;
    final t = state.strings.t;
    return AnimatedBuilder(
      animation: state,
      builder: (context, _) {
        return Scaffold(
          backgroundColor: Colors.white,
          body: Column(
            children: [
              SiteHeader(
                state: state,
                showMenuTools: false,
                onCart: () => openCart(context, state),
              ),
              Expanded(
                child: RefreshIndicator(
                  color: brand,
                  onRefresh: _load,
                  child: ListView(
                    padding: const EdgeInsets.fromLTRB(16, 16, 16, 24),
                    children: [
                      Text(t('notifications'), style: const TextStyle(fontSize: 22, fontWeight: FontWeight.w700, color: brand)),
                      if (state.pushNeedsEnable) ...[
                        const SizedBox(height: 12),
                        FilledButton(
                          style: FilledButton.styleFrom(backgroundColor: brand),
                          onPressed: () => state.enableCustomerPush(),
                          child: Text(t('enable_notifications')),
                        ),
                      ],
                      const SizedBox(height: 16),
                      if (loading)
                        const Padding(
                          padding: EdgeInsets.only(top: 32),
                          child: Center(child: CircularProgressIndicator(color: brand)),
                        )
                      else if (error != null)
                        Text(error!, style: const TextStyle(color: paragraph))
                      else if (!state.signedIn)
                        Text(t('notifications_sign_in'), style: const TextStyle(color: paragraph))
                      else if (state.notifications.isEmpty)
                        Text(t('no_notifications'), style: const TextStyle(color: paragraph))
                      else
                        for (final item in state.notifications) _NotificationTile(
                          item: item,
                          expanded: expandedId == (item['id'] is int ? item['id'] as int : int.tryParse('${item['id']}')),
                          onTap: () => _open(item),
                        ),
                    ],
                  ),
                ),
              ),
            ],
          ),
        );
      },
    );
  }
}

class _NotificationTile extends StatelessWidget {
  const _NotificationTile({required this.item, required this.expanded, required this.onTap});

  final Map<String, dynamic> item;
  final bool expanded;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final unread = item['read'] != true;
    return Padding(
      padding: const EdgeInsets.only(bottom: 10),
      child: Material(
        color: unread ? brandLight : surface,
        borderRadius: BorderRadius.circular(12),
        child: InkWell(
          onTap: onTap,
          borderRadius: BorderRadius.circular(12),
          child: Padding(
            padding: const EdgeInsets.fromLTRB(14, 12, 14, 12),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  item['title']?.toString() ?? '',
                  style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w600, color: heading),
                ),
                const SizedBox(height: 4),
                Text(
                  item['description']?.toString() ?? '',
                  maxLines: expanded ? 20 : 2,
                  overflow: TextOverflow.ellipsis,
                  style: const TextStyle(fontSize: 13, color: paragraph, height: 1.35),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}
