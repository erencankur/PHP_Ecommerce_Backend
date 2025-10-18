import 'package:firebase_auth/firebase_auth.dart';
import 'package:cloud_firestore/cloud_firestore.dart';
import 'package:shared_preferences/shared_preferences.dart';

class SellerAuthService {
  static final FirebaseAuth _auth = FirebaseAuth.instance;

  Future<Map<String, dynamic>> loginSeller(String email, String password) async {
    try {
      final SellerCredential sellerCredential =
          await _auth.signInWithEmailAndPassword(
        email: email,
        password: password,
      );

      // SharedPreferences'a satıcı bilgilerini kaydet
      final prefs = await SharedPreferences.getInstance();

      // Firestore'dan satıcı verilerini al
      final sellerDoc = await FirebaseFirestore.instance
          .collection('sellers')
          .doc(sellerCredential.seller!.uid)
          .get();

      if (!sellerDoc.exists) {
        return {"success": false, "message": "Satıcı hesabı bulunamadı"};
      }

      // Satıcı bilgilerini SharedPreferences'a kaydet
      await prefs.setString('store_name', sellerDoc.data()?['store_name'] ?? '');
      await prefs.setString('official_name', sellerDoc.data()?['official_name'] ?? '');
      await prefs.setString('seller_id', sellerCredential.seller!.uid);

      // Token al (opsiyonel)
      String? token = await sellerCredential.seller?.getIdToken();

      return {"success": true, "message": "Giriş başarılı!", "token": token};
    } on FirebaseAuthException catch (e) {
      String errorMessage = 'Bilinmeyen hata!';
      switch (e.code) {
        case 'seller-not-found':
          errorMessage = 'Satıcı hesabı bulunamadı';
          break;
        case 'wrong-password':
          errorMessage = 'Yanlış şifre';
          break;
        case 'invalid-email':
          errorMessage = 'Geçersiz e-posta adresi';
          break;
        case 'seller-disabled':
          errorMessage = 'Satıcı hesabı devre dışı bırakılmış';
          break;
      }
      return {"success": false, "message": errorMessage};
    } catch (e) {
      return {"success": false, "message": "Bağlantı hatası: $e"};
    }
  }

  Future<Map<String, dynamic>> registerSeller({
    required String storeName,
    required String officialName,
    required String email,
    required String password,
    required String taxNumber,
    required String supportLine,
    String? description,
  }) async {
    try {
      // Email ve şifre ile kullanıcı oluştur
      final SellerCredential sellerCredential =
          await _auth.createSellerWithEmailAndPassword(
        email: email,
        password: password,
      );

      // Satıcı profilini güncelle
      await sellerCredential.seller?.updateDisplayName(storeName);

      // Satıcı bilgilerini Firestore'a kaydet
      await FirebaseFirestore.instance
          .collection('sellers')
          .doc(sellerCredential.seller!.uid)
          .set({
        'seller_id': sellerCredential.seller!.uid,
        'store_name': storeName,
        'official_name': officialName,
        'email': email,
        'description': description ?? '',
        'rating': 0.0,
        'tax_number': taxNumber,
        'support_line': supportLine,
        'email_verified': false,
        'created_at': FieldValue.serverTimestamp(),
        'updated_at': FieldValue.serverTimestamp(),
        'deleted_at': null,
      });

      // Kayıt sonrası giriş yap
      final loginResult = await loginSeller(email, password);
      if (loginResult['success'] == true) {
        return {"status": "success", "message": "Satıcı kaydı ve giriş başarılı!"};
      } else {
        return {
          "status": "error",
          "message":
              "Kayıt başarılı, ancak giriş yapılamadı: ${loginResult['message']}"
        };
      }
    } on FirebaseAuthException catch (e) {
      String errorMessage = 'Kayıt sırasında bir hata oluştu';
      switch (e.code) {
        case 'email-already-in-use':
          errorMessage = 'Bu e-posta adresi zaten kullanılıyor';
          break;
        case 'invalid-email':
          errorMessage = 'Geçersiz e-posta adresi';
          break;
        case 'operation-not-allowed':
          errorMessage = 'E-posta/şifre ile kayıt devre dışı';
          break;
        case 'weak-password':
          errorMessage = 'Şifre çok zayıf';
          break;
      }
      return {"status": "error", "message": errorMessage};
    } catch (e) {
      return {"status": "error", "message": "Bağlantı hatası: $e"};
    }
  }
} 