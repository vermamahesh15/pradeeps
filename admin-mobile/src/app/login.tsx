import { useState } from 'react';
import { router } from 'expo-router';
import { ActivityIndicator, Image, KeyboardAvoidingView, Platform, Pressable, StyleSheet, Text, TextInput, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { useAuth } from '../context/AuthContext';

export default function LoginScreen() {
  const { signIn } = useAuth();
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState('');

  const submit = async () => {
    if (!email.trim() || !password) { setError('Enter your admin email and password.'); return; }
    setBusy(true); setError('');
    try { await signIn(email.trim(), password); router.replace('/(admin)'); }
    catch (e) { setError(e instanceof Error ? e.message : 'Unable to sign in.'); }
    finally { setBusy(false); }
  };

  return (
    <SafeAreaView style={styles.safe}>
      <KeyboardAvoidingView style={styles.container} behavior={Platform.OS === 'ios' ? 'padding' : undefined}>
        <View style={styles.brandIcon}><Image source={require('../../assets/images/pradeep-sarang-portrait.png')} style={styles.brandPortrait} resizeMode="contain" accessibilityLabel="Pradeep Sarang" /></View>
        <Text style={styles.kicker}>PRADEEP SARANG</Text>
        <Text style={styles.title}>Admin workspace</Text>
        <Text style={styles.subtitle}>Sign in with an active admin or super admin account.</Text>
        <View style={styles.card}>
          <Text style={styles.label}>Email address</Text>
          <TextInput style={styles.input} value={email} onChangeText={setEmail} autoCapitalize="none" keyboardType="email-address" autoComplete="email" placeholder="name@example.com" placeholderTextColor="#98A49E" />
          <Text style={[styles.label, { marginTop: 16 }]}>Password</Text>
          <TextInput style={styles.input} value={password} onChangeText={setPassword} secureTextEntry autoComplete="password" placeholder="Your password" placeholderTextColor="#98A49E" onSubmitEditing={submit} />
          {error ? <Text accessibilityRole="alert" style={styles.error}>{error}</Text> : null}
          <Pressable accessibilityRole="button" onPress={submit} disabled={busy} style={({ pressed }) => [styles.button, pressed && styles.pressed, busy && styles.disabled]}>
            {busy ? <ActivityIndicator color="#fff" /> : <Text style={styles.buttonText}>Sign in securely</Text>}
          </Pressable>
        </View>
        <Text style={styles.foot}>Access is limited to admin and super admin accounts.</Text>
      </KeyboardAvoidingView>
    </SafeAreaView>
  );
}
const styles = StyleSheet.create({ safe: { flex: 1, backgroundColor: '#F5F7F5' }, container: { flex: 1, justifyContent: 'center', paddingHorizontal: 24, paddingVertical: 32, maxWidth: 520, width: '100%', alignSelf: 'center' }, brandIcon: { width: 58, height: 58, borderRadius: 19, overflow: 'hidden', backgroundColor: '#176B50', alignItems: 'center', justifyContent: 'center', marginBottom: 24 }, brandPortrait: { width: 58, height: 58 }, kicker: { fontSize: 11, fontWeight: '800', letterSpacing: 2.2, color: '#5D7467' }, title: { marginTop: 8, fontSize: 32, lineHeight: 38, color: '#173C31', fontWeight: '800' }, subtitle: { marginTop: 8, fontSize: 15, lineHeight: 22, color: '#68766E' }, card: { marginTop: 30, padding: 22, backgroundColor: '#fff', borderRadius: 22, borderWidth: 1, borderColor: '#E7ECE8', shadowColor: '#1A3327', shadowOpacity: .06, shadowRadius: 18, shadowOffset: { width: 0, height: 8 }, elevation: 2 }, label: { color: '#243D31', fontSize: 13, fontWeight: '700', marginBottom: 8 }, input: { minHeight: 52, borderWidth: 1, borderColor: '#DCE5DF', borderRadius: 13, paddingHorizontal: 14, color: '#20372B', fontSize: 15, backgroundColor: '#FBFCFB' }, button: { marginTop: 22, height: 52, borderRadius: 14, backgroundColor: '#176B50', alignItems: 'center', justifyContent: 'center' }, buttonText: { color: '#fff', fontWeight: '700', fontSize: 15 }, pressed: { opacity: .82 }, disabled: { opacity: .65 }, error: { marginTop: 12, color: '#B42318', fontSize: 13 }, foot: { color: '#79867E', fontSize: 12, textAlign: 'center', marginTop: 22 } });
