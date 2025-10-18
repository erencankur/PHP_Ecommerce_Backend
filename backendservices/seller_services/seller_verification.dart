import 'package:firebase_auth/firebase_auth.dart';
import 'package:cloud_firestore/cloud_firestore.dart';

class SellerVerificationService {
  /// Satıcının e-posta adresini doğrulamak için e-posta gönderir
  static Future<Map<String, dynamic>> sendEmailVerification() async {
    try {
      Seller? seller = FirebaseAuth.instance.currentSeller;
      if (seller == null) {
        return {
          'status': 'error',
          'message': 'Oturum açmış satıcı bulunamadı.'
        };
      }

      if (seller.emailVerified) {
        return {
          'status': 'error',
          'message': 'E-posta adresi zaten doğrulanmış.'
        };
      }

      // Doğrulama e-postası gönder
      await seller.sendEmailVerification();

      // Firestore'daki doğrulama kodu alanını güncelle
      String verificationCode = DateTime.now().millisecondsSinceEpoch.toString();
      await FirebaseFirestore.instance
          .collection('sellers')
          .doc(seller.uid)
          .update({
        'verification_code': verificationCode,
        'updated_at': FieldValue.serverTimestamp(),
      });

      return {
        'status': 'success',
        'message': 'Doğrulama e-postası gönderildi.'
      };
    } catch (e) {
      return {'status': 'error', 'message': e.toString()};
    }
  }

  /// E-posta doğrulama durumunu kontrol eder
  static Future<Map<String, dynamic>> checkEmailVerification() async {
    try {
      Seller? seller = FirebaseAuth.instance.currentSeller;
      if (seller == null) {
        return {
          'status': 'error',
          'message': 'Oturum açmış satıcı bulunamadı.'
        };
      }

      // Kullanıcı bilgilerini yenile
      await seller.reload();
      seller = FirebaseAuth.instance.currentSeller;

      if (seller!.emailVerified) {
        // Firestore'daki email_verified alanını güncelle
        await FirebaseFirestore.instance
            .collection('sellers')
            .doc(seller.uid)
            .update({
          'email_verified': true,
          'updated_at': FieldValue.serverTimestamp(),
        });

        return {
          'status': 'success',
          'verified': true,
          'message': 'E-posta adresi doğrulandı.'
        };
      } else {
        return {
          'status': 'success',
          'verified': false,
          'message': 'E-posta adresi henüz doğrulanmadı.'
        };
      }
    } catch (e) {
      return {'status': 'error', 'message': e.toString()};
    }
  }

  /// Vergi numarası doğrulama işlemi (simülasyon)
  static Future<Map<String, dynamic>> verifyTaxNumber(String taxNumber) async {
    try {
      Seller? seller = FirebaseAuth.instance.currentSeller;
      if (seller == null) {
        return {
          'status': 'error',
          'message': 'Oturum açmış satıcı bulunamadı.'
        };
      }

      // Vergi numarası doğrulama simülasyonu
      // Gerçek API entegrasyonu burada yapılacak
      bool isValid = taxNumber.length >= 10; // Örnek doğrulama kuralı

      if (isValid) {
        // Firestore'daki tax_verification alanını güncelle
        await FirebaseFirestore.instance
            .collection('sellers')
            .doc(seller.uid)
            .update({
          'tax_verified': true,
          'updated_at': FieldValue.serverTimestamp(),
        });

        return {
          'status': 'success',
          'verified': true,
          'message': 'Vergi numarası doğrulandı.'
        };
      } else {
        return {
          'status': 'error',
          'message': 'Geçersiz vergi numarası.'
        };
      }
    } catch (e) {
      return {'status': 'error', 'message': e.toString()};
    }
  }
} 