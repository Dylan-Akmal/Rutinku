class User {
  const User({
    required this.id,
    required this.name,
    required this.email,
    required this.weeklyRecap,
  });

  factory User.fromJson(Map<String, dynamic> json) => User(
        id: json['id'] as int,
        name: json['name'] as String,
        email: json['email'] as String,
        weeklyRecap: json['weekly_recap'] as bool? ?? true,
      );

  final int id;
  final String name;
  final String email;
  final bool weeklyRecap;
}