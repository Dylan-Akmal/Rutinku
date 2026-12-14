import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:rutinku/models/user.dart';
import 'package:rutinku/screens/login_screen.dart';
import 'package:rutinku/services/api_client.dart';
import 'package:rutinku/state/auth_state.dart';
import 'package:rutinku/theme.dart';
import 'package:rutinku/utils/format.dart';
import 'package:shared_preferences/shared_preferences.dart';

void main() {
  setUp(() => SharedPreferences.setMockInitialValues({}));

  testWidgets('tombol akun demo mengisi email dan kata sandi', (tester) async {
    final auth = AuthState(ApiClient());
    await tester.pumpWidget(MaterialApp(theme: buildAppTheme(), home: LoginScreen(auth: auth)));

    expect(find.text('Masuk'), findsOneWidget);

    await tester.tap(find.text('Isi akun demo'));
    await tester.pump();

    final fields = tester.widgetList<TextField>(find.byType(TextField)).toList();
    expect(fields[0].controller!.text, 'leeah@rutinku.test');
    expect(fields[1].controller!.text, 'rahasia123');
  });

  testWidgets('mode daftar menampilkan kolom nama dan konfirmasi', (tester) async {
    final auth = AuthState(ApiClient());
    await tester.pumpWidget(MaterialApp(theme: buildAppTheme(), home: LoginScreen(auth: auth)));

    await tester.tap(find.text('Belum punya akun? Daftar'));
    await tester.pump();

    expect(find.byType(TextField), findsNWidgets(4));
    expect(find.text('Isi akun demo'), findsNothing);
  });

  test('User.fromJson membaca data dari API', () {
    final user = User.fromJson({
      'id': 1,
      'name': 'Leeah',
      'email': 'leeah@rutinku.test',
      'weekly_recap': false,
    });

    expect(user.name, 'Leeah');
    expect(user.weeklyRecap, isFalse);
  });

  test('initials mengambil dua huruf awal nama', () {
    expect(initials('Dylan Akmal Adi'), 'DA');
    expect(initials('leeah'), 'L');
    expect(initials('   '), '?');
  });
}