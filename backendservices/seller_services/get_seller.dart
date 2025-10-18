import 'package:firebase_auth/firebase_auth.dart';
import 'package:cloud_firestore/cloud_firestore.dart';

class GetSellerService {
  /// Firebase Firestore'dan satıcı bilgilerini getirir.
  static Future<Map<String, dynamic>> getSeller(String token) async {
    try {
      final Seller? seller = FirebaseAuth.instance.currentSeller;
      if (seller == null) {
        return {
          'status': 'error',
          'message': 'Oturum açmış satıcı bulunamadı.'
        };
      }

      // Firestore'dan satıcı belgesini çekiyoruz
      final docRef =
          FirebaseFirestore.instance.collection('sellers').doc(seller.uid);
      final docSnapshot = await docRef.get();

      if (!docSnapshot.exists) {
        return {
          'status': 'error',
          'message': 'Satıcı bilgileri bulunamadı.'
        };
      }

      // Firestore'dan gelen verileri döndürüyoruz
      return {
        'status': 'success',
        'seller': {
          'seller_id': seller.uid,
          'store_name': docSnapshot.data()?['store_name'] ?? 'Mağaza İsmi Yok',
          'official_name': docSnapshot.data()?['official_name'] ?? 'Resmi İsim Yok',
          'email': seller.email ?? 'Email Yok',
          'description': docSnapshot.data()?['description'] ?? 'Açıklama Yok',
          'rating': docSnapshot.data()?['rating'] ?? 0.0,
          'tax_number': docSnapshot.data()?['tax_number'] ?? 'Vergi Numarası Yok',
          'support_line': docSnapshot.data()?['support_line'] ?? 'Destek Hattı Yok',
          'email_verified': docSnapshot.data()?['email_verified'] ?? false,
        }
      };
    } catch (e) {
      return {'status': 'error', 'message': e.toString()};
    }
  }
  
  /// Satıcı ID'sine göre satıcı bilgilerini getirir (müşteri tarafı için)
  static Future<Map<String, dynamic>> getSellerById(String sellerId) async {
    try {
      // Firestore'dan satıcı belgesini çekiyoruz
      final docRef =
          FirebaseFirestore.instance.collection('sellers').doc(sellerId);
      final docSnapshot = await docRef.get();

      if (!docSnapshot.exists) {
        return {
          'status': 'error',
          'message': 'Satıcı bilgileri bulunamadı.'
        };
      }

      // Müşterilere gösterilecek bilgileri döndürüyoruz
      return {
        'status': 'success',
        'seller': {
          'seller_id': sellerId,
          'store_name': docSnapshot.data()?['store_name'] ?? 'Mağaza İsmi Yok',
          'description': docSnapshot.data()?['description'] ?? 'Açıklama Yok',
          'rating': docSnapshot.data()?['rating'] ?? 0.0,
          'support_line': docSnapshot.data()?['support_line'] ?? 'Destek Hattı Yok',
        }
      };
    } catch (e) {
      return {'status': 'error', 'message': e.toString()};
    }
  }
} 