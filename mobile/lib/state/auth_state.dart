import 'package:flutter/foundation.dart';

import '../models/user.dart';
import '../services/api_client.dart';

enum AuthStatus { unknown, authenticated, guest, unreachable }

class AuthState extends ChangeNotifier {
  AuthState(this.api) {
    api.onUnauthorized = _expire;
  }

  final ApiClient api;

  AuthStatus status = AuthStatus.unknown;
  User? user;

  /// Pesan saat server tidak bisa dihubungi ketika aplikasi dibuka.
  String? error;

  /// Membaca token tersimpan lalu memastikan token itu masih berlaku.
  Future<void> restore() async {
    status = AuthStatus.unknown;
    error = null;
    notifyListeners();

    await api.loadToken();
    if (api.token == null) {
      status = AuthStatus.guest;
      notifyListeners();
      return;
    }

    try {
      final data = await api.get('/me') as Map<String, dynamic>;
      user = User.fromJson(data['data'] as Map<String, dynamic>);
      status = AuthStatus.authenticated;
    } on ApiException catch (e) {
      if (e.statusCode == 401) {
        await api.saveToken(null);
        status = AuthStatus.guest;
      } else {
        error = e.message;
        status = AuthStatus.unreachable;
      }
    }
    notifyListeners();
  }

  Future<void> login(String email, String password) async {
    final data = await api.post('/auth/login', {
      'email': email,
      'password': password,
      'device_name': 'android',
    });
    await _startSession(data as Map<String, dynamic>);
  }

  Future<void> register({
    required String name,
    required String email,
    required String password,
    required String passwordConfirmation,
  }) async {
    final data = await api.post('/auth/register', {
      'name': name,
      'email': email,
      'password': password,
      'password_confirmation': passwordConfirmation,
      'device_name': 'android',
    });
    await _startSession(data as Map<String, dynamic>);
  }

  Future<void> logout() async {
    try {
      await api.post('/auth/logout');
    } on ApiException {
      // Token tetap dihapus dari perangkat meskipun server tidak bisa dihubungi.
    } finally {
      await api.saveToken(null);
      user = null;
      status = AuthStatus.guest;
      notifyListeners();
    }
  }

  Future<void> _startSession(Map<String, dynamic> data) async {
    await api.saveToken(data['token'] as String);
    user = User.fromJson(data['user'] as Map<String, dynamic>);
    status = AuthStatus.authenticated;
    notifyListeners();
  }

  /// Token kedaluwarsa atau dicabut (misalnya kata sandi diganti dari web).
  void _expire() {
    if (status != AuthStatus.authenticated) {
      return;
    }
    api.saveToken(null);
    user = null;
    status = AuthStatus.guest;
    notifyListeners();
  }
}