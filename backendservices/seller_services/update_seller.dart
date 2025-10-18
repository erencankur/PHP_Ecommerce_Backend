import 'package:firebase_auth/firebase_auth.dart';
import 'package:cloud_firestore/cloud_firestore.dart';
import 'package:flutter/material.dart';

class UpdateSellerService {
  /// Firebase Auth ve Firestore kullanarak satıcı bilgilerini günceller.
  /// Eğer ilgili alan gönderilmemişse (null veya boş) varsayılan değerler atar.
  static Future<Map<String, dynamic>> updateSeller({
    required BuildContext context,
    String? storeName,
    String? officialName,
    String? email,
    String? description,
    String? taxNumber,
    String? supportLine,
  }) async {
    try {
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

      // Email güncellemesi: gönderilmişse ve farklıysa
      if (email != null && email.isNotEmpty && email != seller.email) {
        try {
          await seller.updateEmail(email);
        } catch (e) {
          ScaffoldMessenger.of(context).showSnackBar(
            SnackBar(
              content: Text("Email güncellenemedi: ${e.toString()}"),
              behavior: SnackBarBehavior.floating,
            ),
          );
          return {'status': 'error', 'message': 'Email güncellenemedi'};
        }
      }

      // Mağaza adı için varsayılan değer atıyoruz
      String finalStoreName =
          (storeName != null && storeName.isNotEmpty) ? storeName : "Mağaza İsmi Yok";
      
      // Resmi isim için varsayılan değer atıyoruz
      String finalOfficialName =
          (officialName != null && officialName.isNotEmpty) ? officialName : "Resmi İsim Yok";

      // Display name güncelleme (mağaza adı)
      await seller.updateDisplayName(finalStoreName);

      // Firestore için güncellenecek verileri oluşturuyoruz
      final docRef =
          FirebaseFirestore.instance.collection('sellers').doc(seller.uid);
      
      // Mevcut belgeyi al
      final docSnapshot = await docRef.get();
      
      Map<String, dynamic> updateData = {
        'store_name': finalStoreName,
        'official_name': finalOfficialName,
        'email': (email != null && email.isNotEmpty) ? email : seller.email,
        'description': (description != null && description.isNotEmpty) 
            ? description 
            : docSnapshot.data()?['description'] ?? 'Açıklama Yok',
        'tax_number': (taxNumber != null && taxNumber.isNotEmpty) 
            ? taxNumber 
            : docSnapshot.data()?['tax_number'] ?? 'Vergi Numarası Yok',
        'support_line': (supportLine != null && supportLine.isNotEmpty) 
            ? supportLine 
            : docSnapshot.data()?['support_line'] ?? 'Destek Hattı Yok',
        'updated_at': FieldValue.serverTimestamp(),
      };

      // Set işlemi ile belge varsa günceller, yoksa oluşturur
      await docRef.set(updateData, SetOptions(merge: true));

      return {
        'status': 'success',
        'message': 'Satıcı bilgileri başarıyla güncellendi.'
      };
    } catch (e) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text("Güncelleme hatası: ${e.toString()}"),
          behavior: SnackBarBehavior.floating,
        ),
      );
      return {'status': 'error', 'message': e.toString()};
    }
  }
  
  /// Satıcı derecesini (rating) güncelleyen metod
  static Future<Map<String, dynamic>> updateSellerRating({
    required String sellerId,
    required double rating,
  }) async {
    try {
      final docRef =
          FirebaseFirestore.instance.collection('sellers').doc(sellerId);
      
      // Mevcut belgeyi al
      final docSnapshot = await docRef.get();
      
      if (!docSnapshot.exists) {
        return {
          'status': 'error',
          'message': 'Satıcı bulunamadı.'
        };
      }
      
      // Rating alanını güncelle
      await docRef.update({
        'rating': rating,
        'updated_at': FieldValue.serverTimestamp(),
      });

      return {
        'status': 'success',
        'message': 'Satıcı derecelendirmesi güncellendi.'
      };
    } catch (e) {
      return {'status': 'error', 'message': e.toString()};
    }
  }
} 