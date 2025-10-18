import 'package:firebase_auth/firebase_auth.dart';
import 'package:cloud_firestore/cloud_firestore.dart';

class UpdateSellerPasswordService {
  /// Firebase Auth kullanarak satıcının şifresini günceller.
  static Future<Map<String, dynamic>> updatePassword({
    required String oldPassword,
    required String newPassword,
    required String newPasswordConfirmation,
  }) async {
    // Yeni şifre onayı kontrolü
    if (newPassword != newPasswordConfirmation) {
      return {
        'status': 'error',
        'message': 'Yeni şifre ve onay şifresi uyuşmuyor.'
      };
    }

    try {
      // Geçerli oturum açmış satıcıyı al
      Seller? seller = FirebaseAuth.instance.currentSeller;
      if (seller == null || seller.email == null) {
        return {'status': 'error', 'message': 'Satıcı bulunamadı.'};
      }

      // Satıcıyı eski şifresiyle yeniden kimlik doğrulama (reauthenticate)
      AuthCredential credential = EmailAuthProvider.credential(
        email: seller.email!,
        password: oldPassword,
      );
      await seller.reauthenticateWithCredential(credential);

      // Yeni şifreyi güncelle
      await seller.updatePassword(newPassword);

      // Firestore'da updated_at alanını güncelle
      await FirebaseFirestore.instance
          .collection('sellers')
          .doc(seller.uid)
          .update({
        'updated_at': FieldValue.serverTimestamp(),
      });

      return {'status': 'success', 'message': 'Şifre başarıyla güncellendi.'};
    } catch (e) {
      return {'status': 'error', 'message': e.toString()};
    }
  }
} 