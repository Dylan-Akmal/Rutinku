/// Alamat API bisa diganti saat build:
/// flutter run --dart-define=API_BASE_URL=http://192.168.1.10:8000/api
class AppConfig {
  // 10.0.2.2 adalah alamat laptop (127.0.0.1) jika dilihat dari dalam emulator Android.
  static const apiBaseUrl = String.fromEnvironment(
    'API_BASE_URL',
    defaultValue: 'http://10.0.2.2:8000/api',
  );
}