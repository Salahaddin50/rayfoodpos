class CartLine {
  CartLine({
    required this.itemId,
    required this.name,
    required this.image,
    required this.quantity,
    required this.convertPrice,
    required this.variationIds,
    required this.variationNames,
    required this.extraIds,
    required this.extraNames,
    required this.variationTotal,
    required this.extraTotal,
    this.instruction = '',
  });

  final int itemId;
  final String name;
  final String image;
  int quantity;
  final double convertPrice;
  final Map<String, int> variationIds;
  final Map<String, String> variationNames;
  final List<int> extraIds;
  final List<String> extraNames;
  final double variationTotal;
  final double extraTotal;
  String instruction;

  double get unitPrice => convertPrice + variationTotal + extraTotal;
  double get total => unitPrice * quantity;

  String get signature {
    final variations = variationIds.entries.map((e) => '${e.key}:${e.value}').toList()..sort();
    final extras = [...extraIds]..sort();
    return '$itemId|${variations.join(',')}|${extras.join(',')}|$instruction';
  }

  Map<String, dynamic> toJson() => {
        'itemId': itemId,
        'name': name,
        'image': image,
        'quantity': quantity,
        'convertPrice': convertPrice,
        'variationIds': variationIds,
        'variationNames': variationNames,
        'extraIds': extraIds,
        'extraNames': extraNames,
        'variationTotal': variationTotal,
        'extraTotal': extraTotal,
        'instruction': instruction,
      };

  factory CartLine.fromJson(Map<String, dynamic> json) {
    return CartLine(
      itemId: json['itemId'] as int,
      name: json['name'] as String,
      image: json['image'] as String? ?? '',
      quantity: json['quantity'] as int,
      convertPrice: (json['convertPrice'] as num).toDouble(),
      variationIds: Map<String, int>.from(
        (json['variationIds'] as Map).map((key, value) => MapEntry(key.toString(), value as int)),
      ),
      variationNames: Map<String, String>.from(
        (json['variationNames'] as Map).map((key, value) => MapEntry(key.toString(), value.toString())),
      ),
      extraIds: (json['extraIds'] as List).map((e) => e as int).toList(),
      extraNames: (json['extraNames'] as List).map((e) => e.toString()).toList(),
      variationTotal: (json['variationTotal'] as num).toDouble(),
      extraTotal: (json['extraTotal'] as num).toDouble(),
      instruction: json['instruction'] as String? ?? '',
    );
  }

  Map<String, dynamic> toOrderItem(int branchId) {
    final attributeIds = variationIds.keys.toList();
    final attributeNames = variationNames.keys.toList();
    final variations = <Map<String, dynamic>>[];
    for (var i = 0; i < attributeIds.length; i++) {
      final attributeId = attributeIds[i];
      variations.add({
        'id': variationIds[attributeId],
        'item_id': itemId,
        'item_attribute_id': int.tryParse(attributeId) ?? attributeId,
        'variation_name': i < attributeNames.length ? attributeNames[i] : '',
        'name': i < attributeNames.length ? variationNames[attributeNames[i]] : '',
      });
    }

    final extras = <Map<String, dynamic>>[];
    for (var i = 0; i < extraIds.length; i++) {
      extras.add({
        'id': extraIds[i],
        'item_id': itemId,
        'name': i < extraNames.length ? extraNames[i] : '',
      });
    }

    return {
      'item_id': itemId,
      'item_price': convertPrice,
      'branch_id': branchId,
      'instruction': instruction,
      'quantity': quantity,
      'discount': 0,
      'total_price': total,
      'item_variation_total': variationTotal,
      'item_extra_total': extraTotal,
      'item_variations': variations,
      'item_extras': extras,
    };
  }
}
