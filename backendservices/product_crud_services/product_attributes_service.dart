import 'package:firebase_auth/firebase_auth.dart';
import 'package:cloud_firestore/cloud_firestore.dart';

class ProductAttributesService {
  /// Bir kategoriye ait özellikleri getirir
  static Future<Map<String, dynamic>> getCategoryAttributes(int categoryId) async {
    try {
      // Mevcut satıcıyı kontrol et
      final Seller? seller = FirebaseAuth.instance.currentSeller;
      if (seller == null) {
        return {
          'status': 'error',
          'message': 'Oturum açmış satıcı bulunamadı.'
        };
      }

      // Kategoriye ait özellikleri getir
      final attributesQuery = await FirebaseFirestore.instance
          .collection('category_attributes')
          .where('category_id', isEqualTo: categoryId)
          .where('deleted_at', isNull: true)
          .get();

      final List<Map<String, dynamic>> attributes = [];
      for (var doc in attributesQuery.docs) {
        final data = doc.data();
        data['attribute_id'] = doc.id;
        attributes.add(data);
      }

      return {
        'status': 'success',
        'attributes': attributes,
      };
    } catch (e) {
      return {'status': 'error', 'message': e.toString()};
    }
  }

  /// Bir ürün için özellik değerleri ekler
  static Future<Map<String, dynamic>> addAttributeValues({
    required String productId,
    required List<Map<String, String>> attributeValues,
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

  /// Mevcut özellik değerlerini günceller
  static Future<Map<String, dynamic>> updateAttributeValue({
    required String attributeValueId,
    required String newValue,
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
      final attrValueDoc = await FirebaseFirestore.instance
          .collection('product_attribute_values')
          .doc(attributeValueId)
          .get();

      if (!attrValueDoc.exists) {
        return {
          'status': 'error',
          'message': 'Ürün özelliği bulunamadı.'
        };
      }

      // İlgili ürünü bul
      final productDoc = await FirebaseFirestore.instance
          .collection('products')
          .doc(attrValueDoc.data()?['product_id'])
          .get();

      // Ürün satıcıya ait mi kontrol et
      if (productDoc.data()?['seller_id'] != seller.uid) {
        return {
          'status': 'error',
          'message': 'Bu özellik üzerinde işlem yapma yetkiniz yok.'
        };
      }

      // Özellik değerini güncelle
      await FirebaseFirestore.instance
          .collection('product_attribute_values')
          .doc(attributeValueId)
          .update({
        'value': newValue,
        'updated_at': FieldValue.serverTimestamp(),
      });

      return {
        'status': 'success',
        'message': 'Ürün özelliği başarıyla güncellendi.'
      };
    } catch (e) {
      return {'status': 'error', 'message': e.toString()};
    }
  }

  /// Bir ürüne ait tüm özellikleri getirir
  static Future<Map<String, dynamic>> getProductAttributeValues(String productId) async {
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

      // Ürün özelliklerini getir
      final attributesQuery = await FirebaseFirestore.instance
          .collection('product_attribute_values')
          .where('product_id', isEqualTo: productId)
          .where('deleted_at', isNull: true)
          .get();

      final List<Map<String, dynamic>> attributeValues = [];
      for (var doc in attributesQuery.docs) {
        final data = doc.data();
        data['attribute_value_id'] = doc.id;

        // Özellik adını getir
        final attributeDoc = await FirebaseFirestore.instance
            .collection('category_attributes')
            .doc(data['attribute_id'].toString())
            .get();

        if (attributeDoc.exists) {
          data['attribute_name'] = attributeDoc.data()?['attribute_name'];
          data['attribute_description'] = attributeDoc.data()?['attribute_description'];
        }

        attributeValues.add(data);
      }

      return {
        'status': 'success',
        'attribute_values': attributeValues,
      };
    } catch (e) {
      return {'status': 'error', 'message': e.toString()};
    }
  }
} 