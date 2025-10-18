import 'package:firebase_auth/firebase_auth.dart';
import 'package:cloud_firestore/cloud_firestore.dart';
import 'package:flutter/material.dart';

class ProductCreateService {
  /// Satıcının yeni bir ürün oluşturmasını sağlar
  static Future<Map<String, dynamic>> createProduct({
    required BuildContext context,
    required String name,
    required String description,
    required double originalPrice,
    required int stockQuantity,
    required int categoryId,
    double? discountPrice,
    List<Map<String, dynamic>>? productImages,
  }) async {
    try {
      // Mevcut satıcıyı kontrol et
      final Seller? seller = FirebaseAuth.instance.currentSeller;
      if (seller == null) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(
            content: Text("Oturum açmış satıcı bulunamadı."),
            behavior: SnackBarBehavior.floating,
          ),
        );
        return {
          'status': 'error',
          'message': 'Oturum açmış satıcı bulunamadı.'
        };
      }

      // Ürün bilgilerini hazırla
      final productData = {
        'name': name,
        'description': description,
        'original_price': originalPrice,
        'discount_price': discountPrice,
        'stock_quantity': stockQuantity,
        'category_id': categoryId,
        'seller_id': seller.uid,
        'created_at': FieldValue.serverTimestamp(),
        'updated_at': FieldValue.serverTimestamp(),
        'deleted_at': null,
      };

      // Ürünü Firestore'a ekle
      DocumentReference productRef = await FirebaseFirestore.instance
          .collection('products')
          .add(productData);

      // Ürün ID'sini al
      String productId = productRef.id;

      // Eğer ürün resimleri varsa, onları da ekle
      if (productImages != null && productImages.isNotEmpty) {
        for (var imageData in productImages) {
          await FirebaseFirestore.instance.collection('product_images').add({
            'product_id': productId,
            'url': imageData['url'],
            'alt_text': imageData['alt_text'] ?? name,
            'created_at': FieldValue.serverTimestamp(),
            'updated_at': FieldValue.serverTimestamp(),
            'deleted_at': null,
          });
        }
      }

      // Stok kaydı oluştur
      await FirebaseFirestore.instance.collection('inventory').add({
        'product_id': productId,
        'current_stock': stockQuantity,
        'reserved_stock': 0,
        'created_at': FieldValue.serverTimestamp(),
        'updated_at': FieldValue.serverTimestamp(),
        'deleted_at': null,
      });

      return {
        'status': 'success',
        'message': 'Ürün başarıyla oluşturuldu.',
        'product_id': productId
      };
    } catch (e) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text("Ürün oluşturma hatası: ${e.toString()}"),
          behavior: SnackBarBehavior.floating,
        ),
      );
      return {'status': 'error', 'message': e.toString()};
    }
  }

  /// Ürüne özellikler ekler
  static Future<Map<String, dynamic>> addProductAttributes({
    required String productId,
    required List<Map<String, dynamic>> attributeValues,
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

      // Ürün satıcıya ait mi kontrol et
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

      if (productDoc.data()?['seller_id'] != seller.uid) {
        return {
          'status': 'error',
          'message': 'Bu ürün üzerinde işlem yapma yetkiniz yok.'
        };
      }

      // Özellik değerlerini ekle
      for (var attributeValue in attributeValues) {
        await FirebaseFirestore.instance.collection('product_attribute_values').add({
          'product_id': productId,
          'attribute_id': attributeValue['attribute_id'],
          'value': attributeValue['value'],
          'created_at': FieldValue.serverTimestamp(),
          'updated_at': FieldValue.serverTimestamp(),
          'deleted_at': null,
        });
      }

      return {
        'status': 'success',
        'message': 'Ürün özellikleri başarıyla eklendi.'
      };
    } catch (e) {
      return {'status': 'error', 'message': e.toString()};
    }
  }
} 