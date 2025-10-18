import 'package:firebase_auth/firebase_auth.dart';
import 'package:cloud_firestore/cloud_firestore.dart';

class ProductGetService {
  /// Satıcının kendi ürünlerini listeler
  static Future<Map<String, dynamic>> getSellerProducts({
    int? limit,
    DocumentSnapshot? startAfterDoc,
    String? searchKeyword,
    int? categoryId,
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

      // Sorgu oluştur
      Query query = FirebaseFirestore.instance
          .collection('products')
          .where('seller_id', isEqualTo: seller.uid)
          .where('deleted_at', isNull: true)
          .orderBy('created_at', descending: true);

      // Arama filtresi uygula
      if (searchKeyword != null && searchKeyword.isNotEmpty) {
        query = query.where('name', isGreaterThanOrEqualTo: searchKeyword)
            .where('name', isLessThanOrEqualTo: searchKeyword + '\uf8ff');
      }

      // Kategori filtresi uygula
      if (categoryId != null) {
        query = query.where('category_id', isEqualTo: categoryId);
      }

      // Sayfalama
      if (startAfterDoc != null) {
        query = query.startAfterDocument(startAfterDoc);
      }

      // Limit
      if (limit != null) {
        query = query.limit(limit);
      }

      // Sorguyu çalıştır
      final querySnapshot = await query.get();
      final List<Map<String, dynamic>> products = [];

      // Ürünleri döngüye al
      for (var doc in querySnapshot.docs) {
        final productData = doc.data() as Map<String, dynamic>;
        productData['product_id'] = doc.id;

        // Ürün resimlerini getir
        final imagesQuery = await FirebaseFirestore.instance
            .collection('product_images')
            .where('product_id', isEqualTo: doc.id)
            .where('deleted_at', isNull: true)
            .get();

        final List<Map<String, dynamic>> images = [];
        for (var imgDoc in imagesQuery.docs) {
          final imgData = imgDoc.data();
          imgData['image_id'] = imgDoc.id;
          images.add(imgData);
        }

        productData['images'] = images;
        products.add(productData);
      }

      return {
        'status': 'success',
        'products': products,
        'last_doc': querySnapshot.docs.isNotEmpty ? querySnapshot.docs.last : null,
        'has_more': querySnapshot.docs.length >= (limit ?? 10),
      };
    } catch (e) {
      return {'status': 'error', 'message': e.toString()};
    }
  }

  /// Belirli bir ürünün detaylarını getirir
  static Future<Map<String, dynamic>> getProductDetails(String productId) async {
    try {
      // Mevcut satıcıyı kontrol et
      final Seller? seller = FirebaseAuth.instance.currentSeller;
      if (seller == null) {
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

      // Ürün verilerini al
      final productData = productDoc.data() as Map<String, dynamic>;
      productData['product_id'] = productId;

      // Ürün resimlerini getir
      final imagesQuery = await FirebaseFirestore.instance
          .collection('product_images')
          .where('product_id', isEqualTo: productId)
          .where('deleted_at', isNull: true)
          .get();

      final List<Map<String, dynamic>> images = [];
      for (var imgDoc in imagesQuery.docs) {
        final imgData = imgDoc.data();
        imgData['image_id'] = imgDoc.id;
        images.add(imgData);
      }
      productData['images'] = images;

      // Ürün özelliklerini getir
      final attributesQuery = await FirebaseFirestore.instance
          .collection('product_attribute_values')
          .where('product_id', isEqualTo: productId)
          .where('deleted_at', isNull: true)
          .get();

      final List<Map<String, dynamic>> attributes = [];
      for (var attrDoc in attributesQuery.docs) {
        final attrData = attrDoc.data();
        attrData['pav_id'] = attrDoc.id;

        // Özellik adını getir
        final attributeDoc = await FirebaseFirestore.instance
            .collection('category_attributes')
            .doc(attrData['attribute_id'].toString())
            .get();

        if (attributeDoc.exists) {
          attrData['attribute_name'] = attributeDoc.data()?['attribute_name'];
        }

        attributes.add(attrData);
      }
      productData['attributes'] = attributes;

      // Stok bilgilerini getir
      final inventoryQuery = await FirebaseFirestore.instance
          .collection('inventory')
          .where('product_id', isEqualTo: productId)
          .where('deleted_at', isNull: true)
          .limit(1)
          .get();

      if (inventoryQuery.docs.isNotEmpty) {
        final inventoryData = inventoryQuery.docs.first.data();
        productData['inventory'] = {
          'inventory_id': inventoryQuery.docs.first.id,
          'current_stock': inventoryData['current_stock'],
          'reserved_stock': inventoryData['reserved_stock'],
        };
      }

      return {
        'status': 'success',
        'product': productData,
      };
    } catch (e) {
      return {'status': 'error', 'message': e.toString()};
    }
  }

  /// Ürün özelliklerini getirir
  static Future<Map<String, dynamic>> getProductAttributes(String productId) async {
    try {
      // Mevcut satıcıyı kontrol et
      final Seller? seller = FirebaseAuth.instance.currentSeller;
      if (seller == null) {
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

      final List<Map<String, dynamic>> attributes = [];
      for (var attrDoc in attributesQuery.docs) {
        final attrData = attrDoc.data();
        attrData['pav_id'] = attrDoc.id;

        // Özellik adını getir
        final attributeDoc = await FirebaseFirestore.instance
            .collection('category_attributes')
            .doc(attrData['attribute_id'].toString())
            .get();

        if (attributeDoc.exists) {
          attrData['attribute_name'] = attributeDoc.data()?['attribute_name'];
          attrData['attribute_description'] = attributeDoc.data()?['attribute_description'];
        }

        attributes.add(attrData);
      }

      return {
        'status': 'success',
        'attributes': attributes,
      };
    } catch (e) {
      return {'status': 'error', 'message': e.toString()};
    }
  }
} 