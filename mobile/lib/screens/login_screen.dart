import 'package:flutter/material.dart';

import '../services/api_client.dart';
import '../state/auth_state.dart';
import '../theme.dart';
import '../widgets/common.dart';

class LoginScreen extends StatefulWidget {
  const LoginScreen({super.key, required this.auth});

  final AuthState auth;

  @override
  State<LoginScreen> createState() => _LoginScreenState();
}

class _LoginScreenState extends State<LoginScreen> {
  final _name = TextEditingController();
  final _email = TextEditingController();
  final _password = TextEditingController();
  final _confirmation = TextEditingController();

  bool _isRegister = false;
  bool _loading = false;
  bool _showPassword = false;
  String? _message;
  Map<String, String> _errors = const {};

  @override
  void dispose() {
    _name.dispose();
    _email.dispose();
    _password.dispose();
    _confirmation.dispose();
    super.dispose();
  }

  void _toggleMode() {
    setState(() {
      _isRegister = !_isRegister;
      _message = null;
      _errors = const {};
    });
  }

  void _fillDemo() {
    setState(() {
      _email.text = 'leeah@rutinku.test';
      _password.text = 'rahasia123';
      _message = null;
      _errors = const {};
    });
  }

  Future<void> _submit() async {
    FocusScope.of(context).unfocus();
    setState(() {
      _loading = true;
      _message = null;
      _errors = const {};
    });

    try {
      if (_isRegister) {
        await widget.auth.register(
          name: _name.text.trim(),
          email: _email.text.trim(),
          password: _password.text,
          passwordConfirmation: _confirmation.text,
        );
      } else {
        await widget.auth.login(_email.text.trim(), _password.text);
      }
    } on ApiException catch (e) {
      if (mounted) {
        setState(() {
          _errors = e.errors;
          _message = e.errors.isEmpty ? e.message : null;
        });
      }
    } finally {
      // Setelah berhasil masuk, layar ini sudah diganti sehingga tidak perlu diperbarui.
      if (mounted) {
        setState(() => _loading = false);
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final textTheme = Theme.of(context).textTheme;

    return Scaffold(
      body: SafeArea(
        child: Center(
          child: SingleChildScrollView(
            padding: const EdgeInsets.all(24),
            child: ConstrainedBox(
              constraints: const BoxConstraints(maxWidth: 420),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  const Center(child: AppLogo(size: 64)),
                  const SizedBox(height: 16),
                  Text(
                    'Rutinku',
                    textAlign: TextAlign.center,
                    style: textTheme.headlineMedium?.copyWith(fontWeight: FontWeight.w800),
                  ),
                  const SizedBox(height: 4),
                  Text(
                    _isRegister
                        ? 'Buat akun dan mulai dari satu kebiasaan kecil.'
                        : 'Masuk untuk mencatat kebiasaan hari ini.',
                    textAlign: TextAlign.center,
                    style: textTheme.bodyMedium?.copyWith(color: AppColors.muted),
                  ),
                  const SizedBox(height: 32),
                  if (_message != null) ...[
                    ErrorBanner(message: _message!),
                    const SizedBox(height: 16),
                  ],
                  if (_isRegister) ...[
                    TextField(
                      controller: _name,
                      textCapitalization: TextCapitalization.words,
                      textInputAction: TextInputAction.next,
                      decoration: InputDecoration(labelText: 'Nama', errorText: _errors['name']),
                    ),
                    const SizedBox(height: 16),
                  ],
                  TextField(
                    controller: _email,
                    keyboardType: TextInputType.emailAddress,
                    autocorrect: false,
                    textInputAction: TextInputAction.next,
                    decoration: InputDecoration(labelText: 'Email', errorText: _errors['email']),
                  ),
                  const SizedBox(height: 16),
                  TextField(
                    controller: _password,
                    obscureText: !_showPassword,
                    textInputAction: _isRegister ? TextInputAction.next : TextInputAction.done,
                    onSubmitted: _isRegister ? null : (_) => _submit(),
                    decoration: InputDecoration(
                      labelText: 'Kata sandi',
                      errorText: _errors['password'],
                      suffixIcon: IconButton(
                        tooltip: _showPassword ? 'Sembunyikan' : 'Tampilkan',
                        icon: Icon(_showPassword ? Icons.visibility_off : Icons.visibility),
                        onPressed: () => setState(() => _showPassword = !_showPassword),
                      ),
                    ),
                  ),
                  if (_isRegister) ...[
                    const SizedBox(height: 16),
                    TextField(
                      controller: _confirmation,
                      obscureText: !_showPassword,
                      textInputAction: TextInputAction.done,
                      onSubmitted: (_) => _submit(),
                      decoration: const InputDecoration(labelText: 'Ulangi kata sandi'),
                    ),
                  ],
                  const SizedBox(height: 24),
                  FilledButton(
                    onPressed: _loading ? null : _submit,
                    child: _loading
                        ? const SizedBox(
                            width: 20,
                            height: 20,
                            child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white),
                          )
                        : Text(_isRegister ? 'Daftar' : 'Masuk'),
                  ),
                  if (!_isRegister) ...[
                    const SizedBox(height: 12),
                    OutlinedButton(
                      onPressed: _loading ? null : _fillDemo,
                      child: const Text('Isi akun demo'),
                    ),
                  ],
                  const SizedBox(height: 16),
                  TextButton(
                    onPressed: _loading ? null : _toggleMode,
                    child: Text(_isRegister ? 'Sudah punya akun? Masuk' : 'Belum punya akun? Daftar'),
                  ),
                ],
              ),
            ),
          ),
        ),
      ),
    );
  }
}