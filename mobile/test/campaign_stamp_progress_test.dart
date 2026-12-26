import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:rayyans_corner/widgets/site_chrome.dart';

void main() {
  testWidgets('campaign stamps fill used circles and leave the rest outlined', (tester) async {
    await tester.pumpWidget(
      const MaterialApp(
        home: Scaffold(
          body: CampaignStampProgress(current: 2, total: 9),
        ),
      ),
    );

    final circles = tester.widgetList<Container>(find.byType(Container)).toList();
    expect(circles, hasLength(9));

    final filled = circles.where((circle) {
      final decoration = circle.decoration as BoxDecoration;
      return decoration.color == brand;
    });
    final empty = circles.where((circle) {
      final decoration = circle.decoration as BoxDecoration;
      return decoration.color == Colors.white;
    });

    expect(filled, hasLength(2));
    expect(empty, hasLength(7));
    expect(find.text('2 / 9'), findsNothing);
  });

  testWidgets('zero progress draws only empty outline circles', (tester) async {
    await tester.pumpWidget(
      const MaterialApp(
        home: Scaffold(
          body: CampaignStampProgress(current: 0, total: 9),
        ),
      ),
    );

    final circles = tester.widgetList<Container>(find.byType(Container)).toList();
    expect(circles, hasLength(9));
    expect(
      circles.every((circle) => (circle.decoration as BoxDecoration).color == Colors.white),
      isTrue,
    );
  });
}
