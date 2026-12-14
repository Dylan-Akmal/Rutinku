import 'dart:ui' show Color;

const _dayNames = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
const _dayShort = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];
const _monthNames = [
  'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
  'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
];

/// Dua huruf awal nama untuk avatar, misalnya "Dylan Akmal" menjadi "DA".
String initials(String name) {
  final result = name
      .trim()
      .split(RegExp(r'\s+'))
      .where((word) => word.isNotEmpty)
      .take(2)
      .map((word) => word[0].toUpperCase())
      .join();
  return result.isEmpty ? '?' : result;
}

/// '2026-12-14' menjadi 'Senin, 14 Desember 2026'.
String longDate(String ymd) {
  final date = DateTime.parse(ymd);
  return '${_dayNames[date.weekday - 1]}, ${date.day} ${_monthNames[date.month - 1]} ${date.year}';
}

/// Sama dengan label frekuensi di web: 'Setiap hari', 'Sen, Rab, Jum', '3× seminggu'.
String frequencyLabel(String type, List<int> daysOfWeek, int? timesPerWeek) {
  switch (type) {
    case 'daily':
      return 'Setiap hari';
    case 'weekdays':
      return daysOfWeek.map((day) => _dayShort[day - 1]).join(', ');
    default:
      return '${timesPerWeek ?? 0}× seminggu';
  }
}

String streakLabel(int count, String unit) => '$count ${unit == 'week' ? 'minggu' : 'hari'}';

/// '#0EA5E9' menjadi Color(0xFF0EA5E9).
Color hexColor(String hex) {
  final value = hex.replaceFirst('#', '');
  return Color(int.parse('FF$value', radix: 16));
}