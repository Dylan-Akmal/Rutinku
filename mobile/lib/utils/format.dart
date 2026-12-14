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