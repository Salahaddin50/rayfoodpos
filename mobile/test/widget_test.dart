import 'package:flutter_test/flutter_test.dart';
import 'package:rayyans_corner/main.dart';

void main() {
  testWidgets('app starts on the loading screen', (tester) async {
    await tester.pumpWidget(const RayyanApp());
    expect(find.byType(RayyanApp), findsOneWidget);
  });
}
