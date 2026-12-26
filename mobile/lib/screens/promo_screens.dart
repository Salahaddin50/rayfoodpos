import 'package:flutter/material.dart';

import '../api/api_client.dart';
import '../state/app_state.dart';
import '../widgets/site_chrome.dart';
import 'screens.dart';

void openCashback(BuildContext context, AppState state) {
  Navigator.push(context, MaterialPageRoute(builder: (_) => CashbackScreen(state: state)));
}

void openCampaign(BuildContext context, AppState state) {
  Navigator.push(context, MaterialPageRoute(builder: (_) => CampaignScreen(state: state)));
}

String promoPhone(String local) {
  var digits = local.replaceAll(RegExp(r'\D'), '');
  if (digits.startsWith('0')) digits = digits.substring(1);
  return '+994$digits';
}

String promoEndDateLabel(dynamic value, String Function(String) t) {
  final raw = value?.toString().trim() ?? '';
  if (raw.isEmpty || raw == 'null') return t('ongoing');
  final parsed = DateTime.tryParse(raw);
  if (parsed == null) return raw;
  final local = parsed.toLocal();
  final day = local.day.toString().padLeft(2, '0');
  final month = local.month.toString().padLeft(2, '0');
  return '$day.$month.${local.year}';
}

class CashbackScreen extends StatefulWidget {
  const CashbackScreen({super.key, required this.state});

  final AppState state;

  @override
  State<CashbackScreen> createState() => _CashbackScreenState();
}

class _CashbackScreenState extends State<CashbackScreen> {
  final phone = TextEditingController();
  final pin = TextEditingController();
  final historySearch = TextEditingController();
  List<Map<String, dynamic>> cashbacks = [];
  Map<String, dynamic>? progress;
  int? joinedId;
  bool searched = false;
  bool pinSet = false;
  bool loading = false;
  int? expandedId;
  String? error;

  String get phoneValue => widget.state.signedIn ? widget.state.whatsapp : promoPhone(phone.text);

  @override
  void initState() {
    super.initState();
    _boot();
  }

  Future<void> _boot() async {
    await _loadList();
    if (widget.state.signedIn) await _check();
  }

  Future<void> _loadList() async {
    try {
      cashbacks = await widget.state.cashbacks();
      if (mounted) setState(() {});
    } catch (e) {
      if (mounted) setState(() => error = e.toString());
    }
  }

  Future<void> _check() async {
    if (phoneValue.replaceAll(RegExp(r'\D'), '').length < 10) {
      setState(() => error = widget.state.strings.t('enter_phone_first'));
      return;
    }
    if (widget.state.branchId == null) {
      setState(() => error = widget.state.strings.t('branch_required'));
      return;
    }
    setState(() {
      loading = true;
      error = null;
    });
    try {
      progress = await widget.state.lookupCashback(phoneValue);
      joinedId = progress?['cashback_id'] == null ? null : asInt(progress!['cashback_id']);
      pinSet = progress?['has_redeem_pin'] == true;
      searched = true;
    } catch (e) {
      error = e.toString();
      searched = false;
    } finally {
      if (mounted) setState(() => loading = false);
    }
  }

  Future<void> _setPin() async {
    final value = pin.text.replaceAll(RegExp(r'\D'), '');
    if (value.length != 4) {
      setState(() => error = widget.state.strings.t('enter_redeem_pin'));
      return;
    }
    setState(() {
      loading = true;
      error = null;
    });
    try {
      await widget.state.setRedeemPin(phoneValue, value);
      pin.clear();
      pinSet = true;
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(widget.state.strings.t('redeem_pin_set'))));
      }
    } catch (e) {
      error = e.toString();
    } finally {
      if (mounted) setState(() => loading = false);
    }
  }

  Future<void> _join(Map<String, dynamic> cashback) async {
    setState(() {
      loading = true;
      error = null;
    });
    try {
      await widget.state.joinCashback(asInt(cashback['id']), phoneValue, pin.text);
      await _check();
    } catch (e) {
      if (mounted) setState(() => error = e.toString());
    } finally {
      if (mounted) setState(() => loading = false);
    }
  }

  List<Map<String, dynamic>> get history {
    final rows = progress?['activities'];
    if (rows is! List) return [];
    final needle = historySearch.text.trim().toLowerCase();
    return rows.whereType<Map>().map((row) => Map<String, dynamic>.from(row)).where((row) {
      if (needle.isEmpty) return true;
      return row.values.join(' ').toLowerCase().contains(needle);
    }).toList();
  }

  @override
  Widget build(BuildContext context) {
    final t = widget.state.strings.t;
    return SitePage(
      body: Column(
        children: [
          SiteHeader(state: widget.state, showMenuTools: false, onCart: () => openCart(context, widget.state)),
          Expanded(
            child: ListView(
              padding: const EdgeInsets.all(16),
              children: [
                Text(t('join_cashback'), textAlign: TextAlign.center, style: const TextStyle(fontSize: 20, fontWeight: FontWeight.w600, color: heading)),
                if (widget.state.signedIn) ...[
                  const SizedBox(height: 8),
                  Text('${t('signed_in_as')} ${widget.state.whatsapp}', textAlign: TextAlign.center, style: const TextStyle(color: heading)),
                ],
                if (!widget.state.signedIn) ...[
                  const SizedBox(height: 16),
                  _PhoneCheck(phone: phone, loading: loading, onCheck: _check, checkLabel: t('check'), whatsappLabel: t('whatsapp')),
                ],
                if (searched && !widget.state.signedIn) ...[
                  const SizedBox(height: 12),
                  _PinBox(pinSet: pinSet, pin: pin, loading: loading, onSet: _setPin, t: t),
                ],
                const SizedBox(height: 16),
                Text(t('available_cashbacks'), style: const TextStyle(fontWeight: FontWeight.w600, color: heading)),
                const SizedBox(height: 8),
                if (cashbacks.isEmpty) Text(t('no_cashbacks'), style: const TextStyle(color: paragraph)),
                for (final row in cashbacks) _cashbackCard(row, t),
                if (searched) ...[
                  const SizedBox(height: 16),
                  Text(t('cashback_history'), style: const TextStyle(fontWeight: FontWeight.w600, color: heading)),
                  TextField(controller: historySearch, decoration: siteField(t('search')), onChanged: (_) => setState(() {})),
                  if (history.isEmpty) Padding(padding: const EdgeInsets.only(top: 8), child: Text(t('no_cashback_activities'), style: const TextStyle(color: paragraph))),
                  for (final row in history)
                    ListTile(
                      contentPadding: EdgeInsets.zero,
                      title: Text(row['type']?.toString() ?? '', style: const TextStyle(color: heading, fontSize: 13)),
                      subtitle: Text('${row['created_at'] ?? ''} ${row['note'] ?? ''}', style: const TextStyle(fontSize: 12)),
                      trailing: Text(widget.state.money(asDouble(row['amount'])), style: const TextStyle(fontWeight: FontWeight.w600)),
                    ),
                ],
                if (error != null) Padding(padding: const EdgeInsets.only(top: 8), child: Text(error!, style: const TextStyle(color: Colors.red))),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _cashbackCard(Map<String, dynamic> row, String Function(String) t) {
    final id = asInt(row['id']);
    final joined = searched && joinedId == id;
    return Container(
      margin: const EdgeInsets.only(bottom: 10),
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(border: Border.all(color: const Color(0xFFE5E7EB)), borderRadius: BorderRadius.circular(12)),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Expanded(child: Text(row['name']?.toString() ?? '', style: const TextStyle(fontWeight: FontWeight.w600, color: heading))),
              Text('${row['cashback_percent']}%', style: const TextStyle(color: Color(0xFF047857), fontWeight: FontWeight.w600)),
              TextButton(onPressed: () => setState(() => expandedId = expandedId == id ? null : id), child: Text(expandedId == id ? t('hide') : t('info'))),
            ],
          ),
          if (row['description'] != null) Text(row['description'].toString(), style: const TextStyle(fontSize: 12, color: paragraph)),
          if (expandedId == id) ...[
            const SizedBox(height: 6),
            Text('${t('end_date')}: ${promoEndDateLabel(row['end_date'], t)}', style: const TextStyle(fontSize: 12, color: paragraph)),
            Text(t('cashback_philosophy'), style: const TextStyle(fontSize: 12, color: paragraph)),
          ],
          const SizedBox(height: 8),
          if (!searched)
            Text(t('enter_phone_to_join'), style: const TextStyle(fontSize: 12, color: paragraph, fontStyle: FontStyle.italic))
          else
            Row(
              children: [
                if (joined)
                  Text('✓ ${t('joined')}', style: const TextStyle(color: Color(0xFF047857), fontWeight: FontWeight.w600))
                else
                  FilledButton(
                    style: FilledButton.styleFrom(backgroundColor: brand, visualDensity: VisualDensity.compact),
                    onPressed: loading ? null : () => _join(row),
                    child: Text(t('join')),
                  ),
                if (joined) ...[
                  const SizedBox(width: 8),
                  OutlinedButton(
                    onPressed: () => _showStatus(t),
                    child: Text(t('status')),
                  ),
                ],
              ],
            ),
        ],
      ),
    );
  }

  void _showStatus(String Function(String) t) {
    final data = progress;
    if (data == null) return;
    showDialog<void>(
      context: context,
      builder: (context) => AlertDialog(
        title: Text(t('cashback_status')),
        content: SingleChildScrollView(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            mainAxisSize: MainAxisSize.min,
            children: [
              Text(data['cashback_name']?.toString() ?? ''),
              const SizedBox(height: 8),
              Text('${t('end_date')}: ${promoEndDateLabel(data['end_date'], t)}', style: const TextStyle(fontSize: 12, color: paragraph)),
              const SizedBox(height: 8),
              Text('${data['cashback_percent']}%'),
              Text('${t('cashback_balance')}: ${widget.state.money(asDouble(data['balance']))}'),
              const SizedBox(height: 8),
              Text(t('cashback_philosophy'), style: const TextStyle(fontSize: 12, color: paragraph)),
              Text(t('cashback_min_redeem').replaceAll('{amount}', widget.state.money(asDouble(data['min_redeem_amount']))), style: const TextStyle(fontSize: 12)),
              Text(t('cashback_claim_any_branch'), style: const TextStyle(fontSize: 12)),
              const SizedBox(height: 8),
              Text(data['has_redeem_pin'] == true ? t('redeem_pin_protected') : t('set_redeem_pin_first'), style: const TextStyle(fontSize: 12, color: Color(0xFFB45309))),
            ],
          ),
        ),
        actions: [TextButton(onPressed: () => Navigator.pop(context), child: Text(t('close')))],
      ),
    );
  }
}

class CampaignScreen extends StatefulWidget {
  const CampaignScreen({super.key, required this.state});

  final AppState state;

  @override
  State<CampaignScreen> createState() => _CampaignScreenState();
}

class _CampaignScreenState extends State<CampaignScreen> {
  final phone = TextEditingController();
  final pin = TextEditingController();
  final historySearch = TextEditingController();
  List<Map<String, dynamic>> campaigns = [];
  Map<String, dynamic>? progress;
  int? joinedId;
  bool searched = false;
  bool pinSet = false;
  bool loading = false;
  int? expandedId;
  String? error;

  String get phoneValue => widget.state.signedIn ? widget.state.whatsapp : promoPhone(phone.text);

  @override
  void initState() {
    super.initState();
    _boot();
  }

  Future<void> _boot() async {
    await _loadList();
    if (widget.state.signedIn) await _check();
  }

  Future<void> _loadList() async {
    try {
      campaigns = await widget.state.campaigns(phone: searched || widget.state.signedIn ? phoneValue : null);
      if (mounted) setState(() {});
    } catch (e) {
      if (mounted) setState(() => error = e.toString());
    }
  }

  Future<void> _check() async {
    if (phoneValue.replaceAll(RegExp(r'\D'), '').length < 10) {
      setState(() => error = widget.state.strings.t('enter_phone_first'));
      return;
    }
    if (widget.state.branchId == null) {
      setState(() => error = widget.state.strings.t('branch_required'));
      return;
    }
    setState(() {
      loading = true;
      error = null;
    });
    try {
      progress = await widget.state.lookupCampaign(phoneValue);
      joinedId = progress?['campaign_id'] == null ? null : asInt(progress!['campaign_id']);
      pinSet = progress?['has_redeem_pin'] == true;
      searched = true;
      await _loadList();
    } catch (e) {
      error = e.toString();
      searched = false;
    } finally {
      if (mounted) setState(() => loading = false);
    }
  }

  Future<void> _setPin() async {
    final value = pin.text.replaceAll(RegExp(r'\D'), '');
    if (value.length != 4) {
      setState(() => error = widget.state.strings.t('enter_redeem_pin'));
      return;
    }
    setState(() {
      loading = true;
      error = null;
    });
    try {
      await widget.state.setRedeemPin(phoneValue, value);
      pin.clear();
      pinSet = true;
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(widget.state.strings.t('redeem_pin_set'))));
      }
    } catch (e) {
      error = e.toString();
    } finally {
      if (mounted) setState(() => loading = false);
    }
  }

  Future<void> _join(Map<String, dynamic> campaign) async {
    setState(() {
      loading = true;
      error = null;
    });
    try {
      await widget.state.joinCampaign(asInt(campaign['id']), phoneValue, pin.text);
      await _check();
    } catch (e) {
      if (mounted) setState(() => error = e.toString());
    } finally {
      if (mounted) setState(() => loading = false);
    }
  }

  List<Map<String, dynamic>> get history {
    final rows = progress?['activities'];
    if (rows is! List) return [];
    final needle = historySearch.text.trim().toLowerCase();
    return rows.whereType<Map>().map((row) => Map<String, dynamic>.from(row)).where((row) {
      if (needle.isEmpty) return true;
      return row.values.join(' ').toLowerCase().contains(needle);
    }).toList();
  }

  @override
  Widget build(BuildContext context) {
    final t = widget.state.strings.t;
    return SitePage(
      body: Column(
        children: [
          SiteHeader(state: widget.state, showMenuTools: false, onCart: () => openCart(context, widget.state)),
          Expanded(
            child: ListView(
              padding: const EdgeInsets.all(16),
              children: [
                Text(t('join_campaign'), textAlign: TextAlign.center, style: const TextStyle(fontSize: 20, fontWeight: FontWeight.w600, color: heading)),
                if (widget.state.signedIn) ...[
                  const SizedBox(height: 8),
                  Text('${t('signed_in_as')} ${widget.state.whatsapp}', textAlign: TextAlign.center, style: const TextStyle(color: heading)),
                ],
                if (!widget.state.signedIn) ...[
                  const SizedBox(height: 16),
                  _PhoneCheck(phone: phone, loading: loading, onCheck: _check, checkLabel: t('check'), whatsappLabel: t('whatsapp')),
                ],
                if (searched && !widget.state.signedIn) ...[
                  const SizedBox(height: 12),
                  _PinBox(pinSet: pinSet, pin: pin, loading: loading, onSet: _setPin, t: t),
                ],
                const SizedBox(height: 16),
                Text(t('available_campaigns'), style: const TextStyle(fontWeight: FontWeight.w600, color: heading)),
                const SizedBox(height: 8),
                if (campaigns.isEmpty) Text(t('no_campaigns'), style: const TextStyle(color: paragraph)),
                for (final row in campaigns) _campaignCard(row, t),
                if (searched) ...[
                  const SizedBox(height: 16),
                  Text(t('campaign_history'), style: const TextStyle(fontWeight: FontWeight.w600, color: heading)),
                  TextField(controller: historySearch, decoration: siteField(t('search')), onChanged: (_) => setState(() {})),
                  if (history.isEmpty) Padding(padding: const EdgeInsets.only(top: 8), child: Text(t('no_campaign_activities'), style: const TextStyle(color: paragraph))),
                  for (final row in history)
                    ListTile(
                      contentPadding: EdgeInsets.zero,
                      title: Text(row['type']?.toString() ?? '', style: const TextStyle(color: heading, fontSize: 13)),
                      subtitle: Text('${row['created_at'] ?? ''} ${row['note'] ?? ''}', style: const TextStyle(fontSize: 12)),
                    ),
                ],
                if (error != null) Padding(padding: const EdgeInsets.only(top: 8), child: Text(error!, style: const TextStyle(color: Colors.red))),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _campaignCard(Map<String, dynamic> row, String Function(String) t) {
    final id = asInt(row['id']);
    final joined = searched && joinedId == id;
    final percentage = row['type_name']?.toString() == 'percentage';
    return Container(
      margin: const EdgeInsets.only(bottom: 10),
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(border: Border.all(color: const Color(0xFFE5E7EB)), borderRadius: BorderRadius.circular(12)),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Expanded(child: Text(row['name']?.toString() ?? '', style: const TextStyle(fontWeight: FontWeight.w600, color: heading))),
              Text(
                percentage ? '${row['discount_value']}%' : t('buy_x_get_free').replaceAll('{count}', '${row['required_purchases'] ?? ''}'),
                style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w600, color: brand),
              ),
              TextButton(onPressed: () => setState(() => expandedId = expandedId == id ? null : id), child: Text(expandedId == id ? t('hide') : t('info'))),
            ],
          ),
          if (row['description'] != null) Text(row['description'].toString(), style: const TextStyle(fontSize: 12, color: paragraph)),
          if (expandedId == id) ...[
            const SizedBox(height: 6),
            Text('${t('end_date')}: ${promoEndDateLabel(row['end_date'], t)}', style: const TextStyle(fontSize: 12, color: paragraph)),
            if (percentage)
              Text('${t('discount')}: ${row['discount_value']}%', style: const TextStyle(fontSize: 12))
            else ...[
              Text('${t('required_purchases')}: ${row['required_purchases'] ?? ''}', style: const TextStyle(fontSize: 12)),
              if (row['free_item'] is Map) Text('${t('free_item')}: ${(row['free_item'] as Map)['name'] ?? ''}', style: const TextStyle(fontSize: 12)),
            ],
          ],
          const SizedBox(height: 8),
          if (!searched)
            Text(t('enter_phone_to_join'), style: const TextStyle(fontSize: 12, color: paragraph, fontStyle: FontStyle.italic))
          else
            Row(
              children: [
                if (joined)
                  Text('✓ ${t('joined')}', style: const TextStyle(color: Color(0xFF047857), fontWeight: FontWeight.w600))
                else if (percentage)
                  Text(t('approach_branch'), style: const TextStyle(fontSize: 12, color: paragraph, fontStyle: FontStyle.italic))
                else
                  FilledButton(
                    style: FilledButton.styleFrom(backgroundColor: brand, visualDensity: VisualDensity.compact),
                    onPressed: loading ? null : () => _join(row),
                    child: Text(t('join')),
                  ),
                if (joined && !percentage) ...[
                  const SizedBox(width: 8),
                  OutlinedButton(onPressed: () => _showStatus(t), child: Text(t('status'))),
                ],
              ],
            ),
        ],
      ),
    );
  }

  void _showStatus(String Function(String) t) {
    final data = progress;
    if (data == null) return;
    showDialog<void>(
      context: context,
      builder: (context) => AlertDialog(
        title: Text(data['is_completed'] == true ? t('campaign_completed') : t('campaign_progress')),
        content: SingleChildScrollView(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            mainAxisSize: MainAxisSize.min,
            children: [
              Text(data['campaign_name']?.toString() ?? ''),
              const SizedBox(height: 8),
              Text('${t('end_date')}: ${promoEndDateLabel(data['end_date'], t)}', style: const TextStyle(fontSize: 12, color: paragraph)),
              const SizedBox(height: 12),
              CampaignStampProgress(
                current: asInt(data['current_progress']),
                total: asInt(data['required_purchases']),
              ),
              if (asInt(data['rewards_available']) > 0) ...[
                const SizedBox(height: 8),
                Text(t('reward_ready'), style: const TextStyle(color: brand)),
              ],
              const SizedBox(height: 8),
              Text(data['has_redeem_pin'] == true ? t('redeem_pin_protected') : t('set_redeem_pin_first'), style: const TextStyle(fontSize: 12, color: Color(0xFFB45309))),
            ],
          ),
        ),
        actions: [TextButton(onPressed: () => Navigator.pop(context), child: Text(t('close')))],
      ),
    );
  }
}

class _PhoneCheck extends StatelessWidget {
  const _PhoneCheck({
    required this.phone,
    required this.loading,
    required this.onCheck,
    required this.checkLabel,
    required this.whatsappLabel,
  });

  final TextEditingController phone;
  final bool loading;
  final VoidCallback onCheck;
  final String checkLabel;
  final String whatsappLabel;

  @override
  Widget build(BuildContext context) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(whatsappLabel, style: const TextStyle(fontWeight: FontWeight.w500, color: heading)),
        const SizedBox(height: 6),
        Row(
          children: [
            Container(
              width: 88,
              height: 48,
              alignment: Alignment.center,
              decoration: BoxDecoration(border: Border.all(color: const Color(0xFFD9DBE9)), borderRadius: BorderRadius.circular(8)),
              child: const Text('+994', style: TextStyle(color: heading)),
            ),
            const SizedBox(width: 8),
            Expanded(child: TextField(controller: phone, keyboardType: TextInputType.phone, decoration: siteField('50xxxxxxx'))),
          ],
        ),
        const SizedBox(height: 10),
        SizedBox(
          width: double.infinity,
          child: FilledButton(
            style: FilledButton.styleFrom(backgroundColor: brand, minimumSize: const Size.fromHeight(48), shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(24))),
            onPressed: loading ? null : onCheck,
            child: Text(checkLabel),
          ),
        ),
      ],
    );
  }
}

class _PinBox extends StatelessWidget {
  const _PinBox({required this.pinSet, required this.pin, required this.loading, required this.onSet, required this.t});

  final bool pinSet;
  final TextEditingController pin;
  final bool loading;
  final VoidCallback onSet;
  final String Function(String) t;

  @override
  Widget build(BuildContext context) {
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(color: const Color(0xFFFFFBEB), border: Border.all(color: const Color(0xFFFDE68A)), borderRadius: BorderRadius.circular(8)),
      child: pinSet
          ? Text(t('redeem_pin_protected'), style: const TextStyle(fontSize: 12, color: Color(0xFF92400E)))
          : Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(t('redeem_pin'), style: const TextStyle(fontWeight: FontWeight.w500, color: heading)),
                const SizedBox(height: 8),
                Row(
                  children: [
                    Expanded(child: TextField(controller: pin, obscureText: true, maxLength: 4, keyboardType: TextInputType.number, decoration: siteField('••••'))),
                    const SizedBox(width: 8),
                    FilledButton(onPressed: loading ? null : onSet, style: FilledButton.styleFrom(backgroundColor: brand), child: Text(t('set_pin'))),
                  ],
                ),
                Text(t('redeem_pin_hint'), style: const TextStyle(fontSize: 11, color: paragraph)),
              ],
            ),
    );
  }
}
