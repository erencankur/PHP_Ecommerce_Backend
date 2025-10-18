import 'package:cloud_firestore/cloud_firestore.dart';
import 'package:firebase_auth/firebase_auth.dart';
import 'package:firebase_messaging/firebase_messaging.dart';
import 'dart:convert';
import 'package:http/http.dart' as http;
import 'package:flutter_dotenv/flutter_dotenv.dart';

Future<void> handleBackgroundMessage(RemoteMessage message) async {
  print("------------------Push Notification Specs------------------");
  print('Title: ${message.notification?.title}');
  print('Body: ${message.notification?.body}');
  print('Payload: ${message.data}');
  print("------------------------------------------------------------");
}

class FirebaseApi {
  final _firebaseMessaging = FirebaseMessaging.instance;

  Future<String?> getDeviceToken() async {
    await _firebaseMessaging.requestPermission();
    final fCMToken = await _firebaseMessaging.getToken();
    print('Token: $fCMToken');
    FirebaseMessaging.onBackgroundMessage(handleBackgroundMessage);
    return fCMToken;
  }

  Future<String?> getUserEmail() async {
    User? user = FirebaseAuth.instance.currentUser;
    if (user != null) {
      print("usermail: ${user.email}");
      return user.email;
    } else {
      return null;
    }
  }

  Future<void> saveTokenToDatabase() async {
    String? token = await getDeviceToken();
    String? email = await getUserEmail();

    final baseUrl = dotenv.env['API_BASE_URL'];
    final url = Uri.parse('$baseUrl/device-tokens');

    final data = {
      'token': token,
      'email': email,
    };

    try {
      final response = await http.post(
        url,
        headers: {
          'Content-Type': 'application/json',
        },
        body: json.encode(data),
      );

      if (response.statusCode == 200) {
        print('Veri başarıyla gönderildi');
      } else {
        print('Hata: ${response.statusCode}');
      }
    } catch (e) {
      print('İstek hatası: $e');
    }
  }

  Future<bool> isCurrentUserSeller() async {
    User? user = FirebaseAuth.instance.currentUser;
    if (user != null) {
      DocumentSnapshot doc = await FirebaseFirestore.instance.collection('sellers').doc(user.uid).get();
      return doc.exists;
    }
    return false;
  }
  
  Future<Map<String, dynamic>?> getCurrentSellerData() async {
    User? user = FirebaseAuth.instance.currentUser;
    if (user != null) {
      DocumentSnapshot doc = await FirebaseFirestore.instance.collection('sellers').doc(user.uid).get();
      if (doc.exists) {
        return doc.data() as Map<String, dynamic>;
      }
    }
    return null;
  }
}
