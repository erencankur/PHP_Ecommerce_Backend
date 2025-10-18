import 'package:firebase_auth/firebase_auth.dart';
import 'package:cloud_firestore/cloud_firestore.dart';
import 'package:flutter/material.dart';
import 'dart:io';
import 'package:firebase_storage/firebase_storage.dart';
import 'package:path/path.dart' as path;

class ProductImageService {
  /// Ürün resmi ekler (url yerine doğrudan dosya ile)
  static Future<Map<String, dynamic>> uploadProductImage({
    required String productId,
    required File imageFile,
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

      // Dosya ismini oluştur
      String fileName = 'product_${productId}_${DateTime.now().millisecondsSinceEpoch}.${path.extension(imageFile.path).replaceAll('.', '')}';

      // Firebase Storage referansını oluştur
      final storageRef = FirebaseStorage.instance
          .ref()
          .child('products')
          .child(productId)
          .child(fileName);

      // Dosyayı yükle
      final uploadTask = storageRef.putFile(imageFile);
      final snapshot = await uploadTask.whenComplete(() => null);

      // Dosya URL'sini al
      final imageUrl = await snapshot.ref.getDownloadURL();

      // Resmi Firestore'a ekle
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
        'message': 'Ürün görseli yüklendi.',
        'image_id': imageRef.id,
        'image_url': imageUrl
      };
    } catch (e) {
      return {'status': 'error', 'message': e.toString()};
    }
  }

  /// Ürün resimlerini getirir
  static Future<Map<String, dynamic>> getProductImages(String productId) async {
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

      // Ürün resimlerini getir
      final imagesQuery = await FirebaseFirestore.instance
          .collection('product_images')
          .where('product_id', isEqualTo: productId)
          .where('deleted_at', isNull: true)
          .get();

      final List<Map<String, dynamic>> images = [];
      for (var doc in imagesQuery.docs) {
        final data = doc.data();
        data['image_id'] = doc.id;
        images.add(data);
      }

      return {
        'status': 'success',
        'images': images,
      };
    } catch (e) {
      return {'status': 'error', 'message': e.toString()};
    }
  }

  /// Ürün resmini günceller (dosya ile)
  static Future<Map<String, dynamic>> updateProductImageWithFile({
    required String imageId,
    required File imageFile,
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
      String productId = imageDoc.data()?['product_id'];
      final productDoc = await FirebaseFirestore.instance
          .collection('products')
          .doc(productId)
          .get();

      // Ürün satıcıya ait mi kontrol et
      if (productDoc.data()?['seller_id'] != seller.uid) {
        return {
          'status': 'error',
          'message': 'Bu görsel üzerinde işlem yapma yetkiniz yok.'
        };
      }

      // Dosya ismini oluştur
      String fileName = 'product_${productId}_${DateTime.now().millisecondsSinceEpoch}.${path.extension(imageFile.path).replaceAll('.', '')}';

      // Firebase Storage referansını oluştur
      final storageRef = FirebaseStorage.instance
          .ref()
          .child('products')
          .child(productId)
          .child(fileName);

      // Dosyayı yükle
      final uploadTask = storageRef.putFile(imageFile);
      final snapshot = await uploadTask.whenComplete(() => null);

      // Dosya URL'sini al
      final imageUrl = await snapshot.ref.getDownloadURL();

      // Eski resim URL'sini al
      String oldImageUrl = imageDoc.data()?['url'];

      // Resmi güncelle
      await FirebaseFirestore.instance
          .collection('product_images')
          .doc(imageId)
          .update({
        'url': imageUrl,
        'alt_text': altText ?? imageDoc.data()?['alt_text'],
        'updated_at': FieldValue.serverTimestamp(),
      });

      // Eski resmi Storage'dan sil (isteğe bağlı)
      if (oldImageUrl != null && oldImageUrl.contains('firebase')) {
        try {
          await FirebaseStorage.instance.refFromURL(oldImageUrl).delete();
        } catch (e) {
          print('Eski görsel silinemedi: $e');
        }
      }

      return {
        'status': 'success',
        'message': 'Ürün görseli güncellendi.',
        'image_url': imageUrl
      };
    } catch (e) {
      return {'status': 'error', 'message': e.toString()};
    }
  }

  /// Ürün resmini siler (Storage'dan da siler)
  static Future<Map<String, dynamic>> deleteProductImage({
    required String imageId,
    required BuildContext context,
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

      // Resmi bul
      final imageDoc = await FirebaseFirestore.instance
          .collection('product_images')
          .doc(imageId)
          .get();

      if (!imageDoc.exists) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(
            content: Text("Ürün görseli bulunamadı."),
            behavior: SnackBarBehavior.floating,
          ),
        );
        return {
          'status': 'error',
          'message': 'Ürün görseli bulunamadı.'
        };
      }

      // İlgili ürünü bul
      String productId = imageDoc.data()?['product_id'];
      final productDoc = await FirebaseFirestore.instance
          .collection('products')
          .doc(productId)
          .get();

      // Ürün satıcıya ait mi kontrol et
      if (productDoc.data()?['seller_id'] != seller.uid) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(
            content: Text("Bu görsel üzerinde işlem yapma yetkiniz yok."),
            behavior: SnackBarBehavior.floating,
          ),
        );
        return {
          'status': 'error',
          'message': 'Bu görsel üzerinde işlem yapma yetkiniz yok.'
        };
      }

      // Resim URL'sini al
      String imageUrl = imageDoc.data()?['url'];

      // Resmi soft-delete et
      await FirebaseFirestore.instance
          .collection('product_images')
          .doc(imageId)
          .update({
        'deleted_at': FieldValue.serverTimestamp(),
        'updated_at': FieldValue.serverTimestamp(),
      });

      // Firebase Storage'dan resmi sil (isteğe bağlı)
      if (imageUrl != null && imageUrl.contains('firebase')) {
        try {
          await FirebaseStorage.instance.refFromURL(imageUrl).delete();
        } catch (e) {
          print('Görsel Storage\'dan silinemedi: $e');
        }
      }

      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(
          content: Text("Ürün görseli silindi."),
          behavior: SnackBarBehavior.floating,
        ),
      );

      return {
        'status': 'success',
        'message': 'Ürün görseli silindi.'
      };
    } catch (e) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text("Görsel silme hatası: ${e.toString()}"),
          behavior: SnackBarBehavior.floating,
        ),
      );
      return {'status': 'error', 'message': e.toString()};
    }
  }
} 