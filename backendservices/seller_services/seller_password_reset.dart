import 'package:firebase_auth/firebase_auth.dart';
import 'package:cloud_firestore/cloud_firestore.dart';

class SellerPasswordResetService {
  /// Satıcı şifre sıfırlama e-postası gönderir
  static Future<Map<String, dynamic>> sendPasswordResetEmail(String email) async {
    try {
      // E-posta adresinin satıcıya ait olup olmadığını kontrol et
      final QuerySnapshot querySnapshot = await FirebaseFirestore.instance
          .collection('sellers')
          .where('email', isEqualTo: email)
          .limit(1)
          .get();

      if (querySnapshot.docs.isEmpty) {
        return {
          'status': 'error',
          'message': 'Bu e-posta adresine sahip satıcı bulunamadı.'
        };
      }

      // Şifre sıfırlama e-postası gönder
      await FirebaseAuth.instance.sendPasswordResetEmail(email: email);

      // Firestore'da sıfırlama token'ını güncelle
      String resetToken = DateTime.now().millisecondsSinceEpoch.toString();
      await FirebaseFirestore.instance
          .collection('sellers')
          .doc(querySnapshot.docs.first.id)
          .update({
        'password_reset_token': resetToken,
        'updated_at': FieldValue.serverTimestamp(),
      });

      return {
        'status': 'success',
        'message': 'Şifre sıfırlama e-postası gönderildi.'
      };
    } catch (e) {
      return {'status': 'error', 'message': e.toString()};
    }
  }

  /// Şifre sıfırlama token'ını kontrol eder
  static Future<Map<String, dynamic>> verifyResetToken({
    required String email,
    required String token,
  }) async {
    try {
      final QuerySnapshot querySnapshot = await FirebaseFirestore.instance
          .collection('sellers')
          .where('email', isEqualTo: email)
          .where('password_reset_token', isEqualTo: token)
          .limit(1)
          .get();

      if (querySnapshot.docs.isEmpty) {
        return {
          'status': 'error',
          'message': 'Geçersiz veya süresi dolmuş token.'
        };
      }

      return {
        'status': 'success',
        'message': 'Token doğrulandı.',
        'seller_id': querySnapshot.docs.first.id
      };
    } catch (e) {
      return {'status': 'error', 'message': e.toString()};
    }
  }

  /// Şifreyi sıfırlar (token doğrulandıktan sonra)
  static Future<Map<String, dynamic>> resetPassword({
    required String email,
    required String newPassword,
  }) async {
    try {
      final auth = FirebaseAuth.instance;
      await auth.sendPasswordResetEmail(email: email);
      
      // Firestore'daki token'ı temizle
      final QuerySnapshot querySnapshot = await FirebaseFirestore.instance
          .collection('sellers')
          .where('email', isEqualTo: email)
          .limit(1)
          .get();
          
      if (querySnapshot.docs.isNotEmpty) {
        await FirebaseFirestore.instance
            .collection('sellers')
            .doc(querySnapshot.docs.first.id)
            .update({
          'password_reset_token': null,
          'updated_at': FieldValue.serverTimestamp(),
        });
      }

      return {
        'status': 'success',
        'message': 'Şifre sıfırlama işlemi başlatıldı. E-posta kutunuzu kontrol edin.'
      };
    } catch (e) {
      return {'status': 'error', 'message': e.toString()};
    }
  }
} 