import 'package:firebase_auth/firebase_auth.dart';
import 'package:cloud_firestore/cloud_firestore.dart';
import 'package:flutter/material.dart';

class ProductUpdateService {
  /// Ürün bilgilerini günceller
  static Future<Map<String, dynamic>> updateProduct({
    required BuildContext context,
    required String productId,
    String? name,
    String? description,
    double? originalPrice,
    double? discountPrice,
    int? stockQuantity,
    int? categoryId,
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

      // Ürünü getir
      final productDoc = await FirebaseFirestore.instance
          .collection('products')
          .doc(productId)
          .get();

      if (!productDoc.exists) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(
            content: Text("Ürün bulunamadı."),
            behavior: SnackBarBehavior.floating,
          ),
        );
        return {
          'status': 'error',
          'message': 'Ürün bulunamadı.'
        };
      }

      // Ürün satıcıya ait mi kontrol et
      if (productDoc.data()?['seller_id'] != seller.uid) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(
            content: Text("Bu ürün üzerinde işlem yapma yetkiniz yok."),
            behavior: SnackBarBehavior.floating,
          ),
        );
        return {
          'status': 'error',
          'message': 'Bu ürün üzerinde işlem yapma yetkiniz yok.'
        };
      }

      // Güncellenecek verileri hazırla
      Map<String, dynamic> updateData = {};

      if (name != null && name.isNotEmpty) {
        updateData['name'] = name;
      }

      if (description != null && description.isNotEmpty) {
        updateData['description'] = description;
      }

      if (originalPrice != null) {
        updateData['original_price'] = originalPrice;
      }

      if (discountPrice != null) {
        updateData['discount_price'] = discountPrice;
      } else if (discountPrice == 0) {
        // 0 gönderilirse discount price'ı kaldır
        updateData['discount_price'] = null;
      }

      if (categoryId != null) {
        updateData['category_id'] = categoryId;
      }

      // Güncelleme tarihi ekle
      updateData['updated_at'] = FieldValue.serverTimestamp();

      // Ürünü güncelle
      await FirebaseFirestore.instance
          .collection('products')
          .doc(productId)
          .update(updateData);

      // Stok miktarı güncellenmek isteniyorsa
      if (stockQuantity != null) {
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
        }
      }

      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(
          content: Text("Ürün başarıyla güncellendi."),
          behavior: SnackBarBehavior.floating,
        ),
      );

      return {
        'status': 'success',
        'message': 'Ürün başarıyla güncellendi.'
      };
    } catch (e) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text("Ürün güncelleme hatası: ${e.toString()}"),
          behavior: SnackBarBehavior.floating,
        ),
      );
      return {'status': 'error', 'message': e.toString()};
    }
  }

  /// Ürün resmi ekler
  static Future<Map<String, dynamic>> addProductImage({
    required String productId,
    required String imageUrl,
    String? altText,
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

      // Resmi ekle
      final imageRef = await FirebaseFirestore.instance
          .collection('product_images')
          .add({
        'product_id': productId,
        'url': imageUrl,
        'alt_text': altText ?? productDoc.data()?['name'] ?? 'Ürün Görseli',
        'created_at': FieldValue.serverTimestamp(),
        'updated_at': FieldValue.serverTimestamp(),
        'deleted_at': null,
      });

      return {
        'status': 'success',
        'message': 'Ürün görseli eklendi.',
        'image_id': imageRef.id
      };
    } catch (e) {
      return {'status': 'error', 'message': e.toString()};
    }
  }

  /// Ürün resmi günceller
  static Future<Map<String, dynamic>> updateProductImage({
    required String imageId,
    String? imageUrl,
    String? altText,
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

      // Resmi bul
      final imageDoc = await FirebaseFirestore.instance
          .collection('product_images')
          .doc(imageId)
          .get();

      if (!imageDoc.exists) {
        return {
          'status': 'error',
          'message': 'Ürün görseli bulunamadı.'
        };
      }

      // İlgili ürünü bul
      final productDoc = await FirebaseFirestore.instance
          .collection('products')
          .doc(imageDoc.data()?['product_id'])
          .get();

      // Ürün satıcıya ait mi kontrol et
      if (productDoc.data()?['seller_id'] != seller.uid) {
        return {
          'status': 'error',
          'message': 'Bu görsel üzerinde işlem yapma yetkiniz yok.'
        };
      }

      // Güncellenecek verileri hazırla
      Map<String, dynamic> updateData = {
        'updated_at': FieldValue.serverTimestamp(),
      };

      if (imageUrl != null && imageUrl.isNotEmpty) {
        updateData['url'] = imageUrl;
      }

      if (altText != null && altText.isNotEmpty) {
        updateData['alt_text'] = altText;
      }

      // Resmi güncelle
      await FirebaseFirestore.instance
          .collection('product_images')
          .doc(imageId)
          .update(updateData);

      return {
        'status': 'success',
        'message': 'Ürün görseli güncellendi.'
      };
    } catch (e) {
      return {'status': 'error', 'message': e.toString()};
    }
  }

  /// Ürün özelliklerini günceller
  static Future<Map<String, dynamic>> updateProductAttribute({
    required String attributeValueId,
    required String value,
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

      // Özellik değerini bul
      final attrDoc = await FirebaseFirestore.instance
          .collection('product_attribute_values')
          .doc(attributeValueId)
          .get();

      if (!attrDoc.exists) {
        return {
          'status': 'error',
          'message': 'Ürün özelliği bulunamadı.'
        };
      }

      // İlgili ürünü bul
      final productDoc = await FirebaseFirestore.instance
          .collection('products')
          .doc(attrDoc.data()?['product_id'])
          .get();

      // Ürün satıcıya ait mi kontrol et
      if (productDoc.data()?['seller_id'] != seller.uid) {
        return {
          'status': 'error',
          'message': 'Bu özellik üzerinde işlem yapma yetkiniz yok.'
        };
      }

      // Özelliği güncelle
      await FirebaseFirestore.instance
          .collection('product_attribute_values')
          .doc(attributeValueId)
          .update({
        'value': value,
        'updated_at': FieldValue.serverTimestamp(),
      });

      return {
        'status': 'success',
        'message': 'Ürün özelliği güncellendi.'
      };
    } catch (e) {
      return {'status': 'error', 'message': e.toString()};
    }
  }
} 