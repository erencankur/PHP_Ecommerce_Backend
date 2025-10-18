import 'package:firebase_auth/firebase_auth.dart';
import 'package:cloud_firestore/cloud_firestore.dart';
import 'package:flutter/material.dart';

class ProductDeleteService {
  /// Ürünü yumuşak silme (soft delete) ile siler
  static Future<Map<String, dynamic>> deleteProduct({
    required BuildContext context,
    required String productId,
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

      // Ürünü yumuşak sil (deleted_at alanını güncelle)
      await FirebaseFirestore.instance
          .collection('products')
          .doc(productId)
          .update({
        'deleted_at': FieldValue.serverTimestamp(),
        'updated_at': FieldValue.serverTimestamp(),
      });

      // İlişkili resimleri soft-delete et
      final imagesQuery = await FirebaseFirestore.instance
          .collection('product_images')
          .where('product_id', isEqualTo: productId)
          .where('deleted_at', isNull: true)
          .get();

      for (var doc in imagesQuery.docs) {
        await FirebaseFirestore.instance
            .collection('product_images')
            .doc(doc.id)
            .update({
          'deleted_at': FieldValue.serverTimestamp(),
          'updated_at': FieldValue.serverTimestamp(),
        });
      }

      // İlişkili özellikleri soft-delete et
      final attributesQuery = await FirebaseFirestore.instance
          .collection('product_attribute_values')
          .where('product_id', isEqualTo: productId)
          .where('deleted_at', isNull: true)
          .get();

      for (var doc in attributesQuery.docs) {
        await FirebaseFirestore.instance
            .collection('product_attribute_values')
            .doc(doc.id)
            .update({
          'deleted_at': FieldValue.serverTimestamp(),
          'updated_at': FieldValue.serverTimestamp(),
        });
      }

      // İlişkili envanter kaydını soft-delete et
      final inventoryQuery = await FirebaseFirestore.instance
          .collection('inventory')
          .where('product_id', isEqualTo: productId)
          .where('deleted_at', isNull: true)
          .get();

      for (var doc in inventoryQuery.docs) {
        await FirebaseFirestore.instance
            .collection('inventory')
            .doc(doc.id)
            .update({
          'deleted_at': FieldValue.serverTimestamp(),
          'updated_at': FieldValue.serverTimestamp(),
        });
      }

      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(
          content: Text("Ürün başarıyla silindi."),
          behavior: SnackBarBehavior.floating,
        ),
      );

      return {
        'status': 'success',
        'message': 'Ürün başarıyla silindi.'
      };
    } catch (e) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text("Ürün silme hatası: ${e.toString()}"),
          behavior: SnackBarBehavior.floating,
        ),
      );
      return {'status': 'error', 'message': e.toString()};
    }
  }

  /// Ürün resmini siler
  static Future<Map<String, dynamic>> deleteProductImage({
    required String imageId,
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

      // Resmi soft-delete et
      await FirebaseFirestore.instance
          .collection('product_images')
          .doc(imageId)
          .update({
        'deleted_at': FieldValue.serverTimestamp(),
        'updated_at': FieldValue.serverTimestamp(),
      });

      return {
        'status': 'success',
        'message': 'Ürün görseli silindi.'
      };
    } catch (e) {
      return {'status': 'error', 'message': e.toString()};
    }
  }

  /// Ürün özelliğini siler
  static Future<Map<String, dynamic>> deleteProductAttribute({
    required String attributeValueId,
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

      // Özelliği soft-delete et
      await FirebaseFirestore.instance
          .collection('product_attribute_values')
          .doc(attributeValueId)
          .update({
        'deleted_at': FieldValue.serverTimestamp(),
        'updated_at': FieldValue.serverTimestamp(),
      });

      return {
        'status': 'success',
        'message': 'Ürün özelliği silindi.'
      };
    } catch (e) {
      return {'status': 'error', 'message': e.toString()};
    }
  }
} 