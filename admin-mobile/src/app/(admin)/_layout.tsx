import { Redirect, Stack } from 'expo-router';
import { ActivityIndicator, StyleSheet, View } from 'react-native';
import { useAuth } from '../../context/AuthContext';

export default function AdminLayout() {
  const { ready, user } = useAuth();
  if (!ready) return <View style={styles.loading}><ActivityIndicator color="#176B50" /></View>;
  if (!user) return <Redirect href="/login" />;
  return <Stack screenOptions={{ headerShown: false, contentStyle: { backgroundColor: '#F5F7F5' } }} />;
}
const styles = StyleSheet.create({ loading: { flex: 1, alignItems: 'center', justifyContent: 'center', backgroundColor: '#F5F7F5' } });
