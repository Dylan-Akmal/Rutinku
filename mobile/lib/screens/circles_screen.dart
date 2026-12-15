import 'package:flutter/material.dart';

import '../models/circle.dart';
import '../services/api_client.dart';
import '../state/auth_state.dart';
import '../theme.dart';
import '../widgets/common.dart';
import 'circle_detail_screen.dart';

class CirclesScreen extends StatefulWidget {
  const CirclesScreen({super.key, required this.auth});

  final AuthState auth;

  @override
  State<CirclesScreen> createState() => _CirclesScreenState();
}

class _CirclesScreenState extends State<CirclesScreen> {
  List<CircleSummary> _circles = const [];
  int _maxCircles = 5;
  bool _loading = true;
  String? _error;

  ApiClient get _api => widget.auth.api;

  bool get _limitReached => _circles.length >= _maxCircles;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    try {
      final json = await _api.get('/circles') as Map<String, dynamic>;
      final meta = json['meta'] as Map<String, dynamic>?;
      if (mounted) {
        setState(() {
          _circles = (json['data'] as List)
              .map((item) => CircleSummary.fromJson(item as Map<String, dynamic>))
              .toList();
          _maxCircles = meta?['max_circles'] as int? ?? 5;
          _error = null;
        });
      }
    } on ApiException catch (e) {
      if (mounted) {
        setState(() => _error = e.message);
      }
    } finally {
      if (mounted) {
        setState(() => _loading = false);
      }
    }
  }

  Future<void> _openForm({required bool join}) async {
    final circleId = await showDialog<int>(
      context: context,
      builder: (context) => _CircleFormDialog(api: _api, join: join),
    );
    if (circleId != null) {
      await _openDetail(circleId);
    }
  }

  Future<void> _openDetail(int circleId) async {
    await Navigator.of(context).push(
      MaterialPageRoute<void>(
        builder: (context) => CircleDetailScreen(auth: widget.auth, circleId: circleId),
      ),
    );
    // Bisa saja pengguna keluar dari lingkaran di halaman detail.
    await _load();
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('Lingkaran')),
      body: RefreshIndicator(
        onRefresh: _load,
        child: ListView(
          physics: const AlwaysScrollableScrollPhysics(),
          padding: const EdgeInsets.fromLTRB(16, 0, 16, 24),
          children: [
            Text(
              'Saling pantau progres bersama teman. ${_circles.length} dari $_maxCircles lingkaran terpakai.',
              style: const TextStyle(color: AppColors.muted),
            ),
            const SizedBox(height: 12),
            Row(
              children: [
                Expanded(
                  child: OutlinedButton(
                    onPressed: _limitReached ? null : () => _openForm(join: true),
                    child: const Text('Gabung dengan kode'),
                  ),
                ),
                const SizedBox(width: 8),
                Expanded(
                  child: FilledButton(
                    onPressed: _limitReached ? null : () => _openForm(join: false),
                    child: const Text('Buat lingkaran'),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 16),
            if (_error != null) ...[
              ErrorBanner(message: _error!),
              const SizedBox(height: 16),
            ],
            if (_loading)
              const Padding(
                padding: EdgeInsets.only(top: 48),
                child: Center(child: CircularProgressIndicator()),
              )
            else if (_circles.isEmpty)
              const Card(
                child: Padding(
                  padding: EdgeInsets.all(32),
                  child: Column(
                    children: [
                      Text('👥', style: TextStyle(fontSize: 32)),
                      SizedBox(height: 8),
                      Text('Belum ada lingkaran', style: TextStyle(fontWeight: FontWeight.w700)),
                      SizedBox(height: 4),
                      Text(
                        'Buat lingkaran lalu bagikan kodenya, atau gabung dengan kode dari temanmu.',
                        textAlign: TextAlign.center,
                        style: TextStyle(color: AppColors.muted),
                      ),
                    ],
                  ),
                ),
              )
            else
              for (final circle in _circles)
                Padding(
                  padding: const EdgeInsets.only(bottom: 12),
                  child: Card(
                    child: ListTile(
                      contentPadding: const EdgeInsets.symmetric(horizontal: 20, vertical: 8),
                      title: Text(circle.name, style: const TextStyle(fontWeight: FontWeight.w700)),
                      subtitle: Text('👥 ${circle.memberCount}/${circle.maxMembers} anggota'),
                      trailing: Row(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          if (circle.isOwner) const _Badge(label: 'Pemilik'),
                          const Icon(Icons.chevron_right_rounded, color: AppColors.muted),
                        ],
                      ),
                      onTap: () => _openDetail(circle.id),
                    ),
                  ),
                ),
          ],
        ),
      ),
    );
  }
}

class _Badge extends StatelessWidget {
  const _Badge({required this.label});

  final String label;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 3),
      decoration: BoxDecoration(color: AppColors.brandLight, borderRadius: BorderRadius.circular(99)),
      child: Text(
        label,
        style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: AppColors.brandDark),
      ),
    );
  }
}

/// Dialog untuk membuat lingkaran atau gabung lewat kode. Mengembalikan id lingkaran.
class _CircleFormDialog extends StatefulWidget {
  const _CircleFormDialog({required this.api, required this.join});

  final ApiClient api;
  final bool join;

  @override
  State<_CircleFormDialog> createState() => _CircleFormDialogState();
}

class _CircleFormDialogState extends State<_CircleFormDialog> {
  final _controller = TextEditingController();
  bool _saving = false;
  String? _error;

  @override
  void dispose() {
    _controller.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    final value = widget.join
        ? _controller.text.toUpperCase().replaceAll(RegExp(r'\s'), '')
        : _controller.text.trim();
    if (value.isEmpty) {
      return;
    }

    setState(() {
      _saving = true;
      _error = null;
    });

    try {
      final json = widget.join
          ? await widget.api.post('/circles/join', {'invite_code': value})
          : await widget.api.post('/circles', {'name': value});
      final circleId = ((json as Map<String, dynamic>)['data'] as Map<String, dynamic>)['id'] as int;
      if (!mounted) {
        return;
      }
      Navigator.pop(context, circleId);
    } on ApiException catch (e) {
      if (mounted) {
        setState(() => _error = e.errors['invite_code'] ?? e.errors['name'] ?? e.message);
      }
    } finally {
      if (mounted) {
        setState(() => _saving = false);
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    return AlertDialog(
      title: Text(widget.join ? 'Gabung lingkaran' : 'Buat lingkaran'),
      content: TextField(
        controller: _controller,
        autofocus: true,
        maxLength: widget.join ? 8 : 50,
        textCapitalization: widget.join ? TextCapitalization.characters : TextCapitalization.sentences,
        style: widget.join
            ? const TextStyle(fontFamily: 'monospace', fontSize: 20, letterSpacing: 6, fontWeight: FontWeight.w700)
            : null,
        onSubmitted: (_) => _submit(),
        decoration: InputDecoration(
          labelText: widget.join ? 'Kode undangan' : 'Nama lingkaran',
          hintText: widget.join ? 'K7MPQ2XR' : 'Contoh: Teman Kos',
          helperText: widget.join ? 'Minta kode 8 karakter dari pemilik lingkaran.' : null,
          errorText: _error,
          errorMaxLines: 3,
        ),
      ),
      actions: [
        TextButton(onPressed: () => Navigator.pop(context), child: const Text('Batal')),
        FilledButton(
          onPressed: _saving ? null : _submit,
          child: Text(_saving ? 'Memproses...' : (widget.join ? 'Gabung' : 'Buat')),
        ),
      ],
    );
  }
}