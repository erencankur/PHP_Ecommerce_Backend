import 'package:firebase_auth/firebase_auth.dart';
import 'package:cloud_firestore/cloud_firestore.dart';

class ProductInventoryService {
  /// Ürün stok miktarını günceller
  static Future<Map<String, dynamic>> updateStock({
    required String productId,
    required int stockQuantity,
  }) async {
    try {
      // Mevcut satıcıyı kontrol et
      final Seller? seller = FirebaseAuth.instance.currentSeller;
      if (seller == null) {
        return {
          'status': 'error',
          'message': 'Oturum açmış satıcı bulunamadı.'
        };
      }

      // Ürünü kontrol et
      final productDoc = await FirebaseFirestore.instance
          .collection('products')
          .doc(productId)
          .get();

      if (!productDoc.exists) {
        return {
          'status': 'error',
          'message': 'Ürün bulunamadı.'
        };
      }

      // Ürün satıcıya ait mi kontrol et
      if (productDoc.data()?['seller_id'] != seller.uid) {
        return {
          'status': 'error',
          'message': 'Bu ürün üzerinde işlem yapma yetkiniz yok.'
        };
      }

      // Stok kaydını bul
      final inventoryQuery = await FirebaseFirestore.instance
          .collection('inventory')
          .where('product_id', isEqualTo: productId)
          .where('deleted_at', isNull: true)
          .limit(1)
          .get();

      if (inventoryQuery.docs.isNotEmpty) {
        // Mevcut stok kaydını güncelle
        await FirebaseFirestore.instance
            .collection('inventory')
            .doc(inventoryQuery.docs.first.id)
            .update({
          'current_stock': stockQuantity,
          'updated_at': FieldValue.serverTimestamp(),
        });

        // Ürün tablosundaki stok_quantity'yi de güncelle
        await FirebaseFirestore.instance
            .collection('products')
            .doc(productId)
            .update({
          'stock_quantity': stockQuantity,
          'updated_at': FieldValue.serverTimestamp(),
        });
      } else {
        // Stok kaydı yoksa oluştur
        await FirebaseFirestore.instance.collection('inventory').add({
          'product_id': productId,
          'current_stock': stockQuantity,
          'reserved_stock': 0,
          'created_at': FieldValue.serverTimestamp(),
          'updated_at': FieldValue.serverTimestamp(),
          'deleted_at': null,
        });

        // Ürün tablosundaki stok_quantity'yi de güncelle
        await FirebaseFirestore.instance
            .collection('products')
            .doc(productId)
            .update({
          'stock_quantity': stockQuantity,
          'updated_at': FieldValue.serverTimestamp(),
        });
      }

      return {
        'status': 'success',
        'message': 'Stok miktarı başarıyla güncellendi.'
      };
    } catch (e) {
      return {'status': 'error', 'message': e.toString()};
    }
  }

  /// Stok hareketleri ekler
  static Future<Map<String, dynamic>> addStockMovement({
    required String productId,
    required String movementType, // 'IN', 'OUT', 'RESERVE', 'RELEASE'
    required int quantity,
    String? note,
  }) async {
    try {
      // Mevcut satıcıyı kontrol et
      final Seller? seller = FirebaseAuth.instance.currentSeller;
      if (seller == null) {
        return {
          'status': 'error',
          'message': 'Oturum açmış satıcı bulunamadı.'
        };
      }

      // Ürünü kontrol et
      final productDoc = await FirebaseFirestore.instance
          .collection('products')
          .doc(productId)
          .get();

      if (!productDoc.exists) {
        return {
          'status': 'error',
          'message': 'Ürün bulunamadı.'
        };
      }

      // Ürün satıcıya ait mi kontrol et
      if (productDoc.data()?['seller_id'] != seller.uid) {
        return {
          'status': 'error',
          'message': 'Bu ürün üzerinde işlem yapma yetkiniz yok.'
        };
      }

      // Stok kaydını bul
      final inventoryQuery = await FirebaseFirestore.instance
          .collection('inventory')
          .where('product_id', isEqualTo: productId)
          .where('deleted_at', isNull: true)
          .limit(1)
          .get();

      String inventoryId;
      if (inventoryQuery.docs.isNotEmpty) {
        inventoryId = inventoryQuery.docs.first.id;
        final inventoryData = inventoryQuery.docs.first.data();
        int currentStock = inventoryData['current_stock'] ?? 0;
        int reservedStock = inventoryData['reserved_stock'] ?? 0;

        // Hareket tipine göre stok durumunu güncelle
        if (movementType == 'IN') {
          currentStock += quantity;
        } else if (movementType == 'OUT') {
          if (currentStock < quantity) {
            return {
              'status': 'error',
              'message': 'Yetersiz stok miktarı.'
            };
          }
          currentStock -= quantity;
        } else if (movementType == 'RESERVE') {
          if (currentStock < quantity) {
            return {
              'status': 'error',
              'message': 'Yetersiz stok miktarı.'
            };
          }
          currentStock -= quantity;
          reservedStock += quantity;
        } else if (movementType == 'RELEASE') {
          if (reservedStock < quantity) {
            return {
              'status': 'error',
              'message': 'Yetersiz rezerve stok miktarı.'
            };
          }
          reservedStock -= quantity;
          currentStock += quantity;
        } else {
          return {
            'status': 'error',
            'message': 'Geçersiz hareket tipi.'
          };
        }

        // Stok kaydını güncelle
        await FirebaseFirestore.instance
            .collection('inventory')
            .doc(inventoryId)
            .update({
          'current_stock': currentStock,
          'reserved_stock': reservedStock,
          'updated_at': FieldValue.serverTimestamp(),
        });

        // Ürün tablosundaki stok_quantity'yi de güncelle
        await FirebaseFirestore.instance
            .collection('products')
            .doc(productId)
            .update({
          'stock_quantity': currentStock,
          'updated_at': FieldValue.serverTimestamp(),
        });
      } else {
        // Stok kaydı yoksa hareket tipine göre yeni kayıt oluştur
        if (movementType != 'IN') {
          return {
            'status': 'error',
            'message': 'Ürünün stok kaydı bulunmamaktadır. Önce stok girişi yapın.'
          };
        }

        final inventoryRef = await FirebaseFirestore.instance.collection('inventory').add({
          'product_id': productId,
          'current_stock': quantity,
          'reserved_stock': 0,
          'created_at': FieldValue.serverTimestamp(),
          'updated_at': FieldValue.serverTimestamp(),
          'deleted_at': null,
        });

        inventoryId = inventoryRef.id;

        // Ürün tablosundaki stok_quantity'yi de güncelle
        await FirebaseFirestore.instance
            .collection('products')
            .doc(productId)
            .update({
          'stock_quantity': quantity,
          'updated_at': FieldValue.serverTimestamp(),
        });
      }

      // Stok hareketini kaydet
      await FirebaseFirestore.instance.collection('stock_movements').add({
        'inventory_id': inventoryId,
        'movement_type': movementType,
        'quantity': quantity,
        'note': note ?? '',
        'created_at': FieldValue.serverTimestamp(),
        'updated_at': FieldValue.serverTimestamp(),
        'deleted_at': null,
      });

      return {
        'status': 'success',
        'message': 'Stok hareketi başarıyla kaydedildi.'
      };
    } catch (e) {
      return {'status': 'error', 'message': e.toString()};
    }
  }

  /// Ürün stok bilgilerini getirir
  static Future<Map<String, dynamic>> getProductInventory(String productId) async {
    try {
      // Mevcut satıcıyı kontrol et
      final Seller? seller = FirebaseAuth.instance.currentSeller;
      if (seller == null) {
        return {
          'status': 'error',
          'message': 'Oturum açmış satıcı bulunamadı.'
        };
      }

      // Ürünü kontrol et
      final productDoc = await FirebaseFirestore.instance
          .collection('products')
          .doc(productId)
          .get();

      if (!productDoc.exists) {
        return {
          'status': 'error',
          'message': 'Ürün bulunamadı.'
        };
      }

      // Ürün satıcıya ait mi kontrol et
      if (productDoc.data()?['seller_id'] != seller.uid) {
        return {
          'status': 'error',
          'message': 'Bu ürün üzerinde işlem yapma yetkiniz yok.'
        };
      }

      // Stok bilgilerini getir
      final inventoryQuery = await FirebaseFirestore.instance
          .collection('inventory')
          .where('product_id', isEqualTo: productId)
          .where('deleted_at', isNull: true)
          .limit(1)
          .get();

      Map<String, dynamic> inventoryData = {};
      if (inventoryQuery.docs.isNotEmpty) {
        inventoryData = inventoryQuery.docs.first.data();
        inventoryData['inventory_id'] = inventoryQuery.docs.first.id;
      } else {
        inventoryData = {
          'current_stock': 0,
          'reserved_stock': 0,
          'inventory_id': null,
        };
      }

      // Stok hareketlerini getir
      final movementsQuery = await FirebaseFirestore.instance
          .collection('stock_movements')
          .where('inventory_id', isEqualTo: inventoryData['inventory_id'])
          .where('deleted_at', isNull: true)
          .orderBy('created_at', descending: true)
          .limit(10)
          .get();

      final List<Map<String, dynamic>> movements = [];
      for (var doc in movementsQuery.docs) {
        final data = doc.data();
        data['movement_id'] = doc.id;
        movements.add(data);
      }

      inventoryData['movements'] = movements;

      return {
        'status': 'success',
        'inventory': inventoryData,
      };
    } catch (e) {
      return {'status': 'error', 'message': e.toString()};
    }
  }
} 