import { useEffect, useState } from 'react';
import { View, Text, TextInput, Pressable, KeyboardAvoidingView, StyleSheet } from 'react-native';
import * as SecureStore from 'expo-secure-store';
import Dashboard from './Dashboard';

const API = process.env.EXPO_PUBLIC_API_URL || 'http://192.168.31.12:8000';

async function api(path, method = 'GET', body) {
  const token = await SecureStore.getItemAsync('token');
  const res = await fetch(`${API}/api/employee/${path}`, {
    method,
    headers: {
      Accept: 'application/json',
      'Content-Type': 'application/json',
      ...(token && { Authorization: `Bearer ${token}` }),
    },
    body: body && JSON.stringify(body),
  });
  const data = await res.json().catch(() => ({}));
  if (res.status === 429) throw new Error('Too many attempts. Wait a minute and try again.');
  if (!res.ok) {
    const error = new Error(data.message || 'Server error. Try again.');
    error.status = res.status;
    throw error;
  }
  return data;
}

export default function App() {
  const [employee, setEmployee] = useState(null);
  const [login, setLogin] = useState('');
  const [password, setPassword] = useState('');
  const [error, setError] = useState('');
  const [busy, setBusy] = useState(false);

  // Stay signed in after the app is reopened
  useEffect(() => {
    (async () => {
      if (!(await SecureStore.getItemAsync('token'))) return;
      try {
        setEmployee(await api('me'));
      } catch (e) {
        if (e.status === 401) await SecureStore.deleteItemAsync('token');
      }
    })();
  }, []);

  async function signIn() {
    if (!login.trim() || !password) return setError('Enter your email or mobile and password.');
    setBusy(true);
    setError('');
    try {
      const data = await api('login', 'POST', { login: login.trim(), password });
      await SecureStore.setItemAsync('token', data.token);
      setEmployee(data.employee);
      setPassword('');
    } catch (e) {
      setError(e.message === 'Network request failed' ? 'Cannot reach the server. Check your connection.' : e.message);
    } finally {
      setBusy(false);
    }
  }

  async function signOut() {
    await api('logout', 'POST').catch(() => {});
    await SecureStore.deleteItemAsync('token');
    setEmployee(null);
  }

  if (employee) return <Dashboard api={api} employee={employee} onSignOut={signOut} />;

  return (
    <KeyboardAvoidingView style={s.screen} behavior="padding">
      <View style={s.card}>
        <Text style={s.title}>CHRONIX</Text>
        <Text>Employee sign in</Text>
        <TextInput style={s.input} placeholder="Email or mobile number" placeholderTextColor="#667"
          autoCapitalize="none" autoCorrect={false} value={login} onChangeText={setLogin} />
        <TextInput style={s.input} placeholder="Password" placeholderTextColor="#667"
          secureTextEntry value={password} onChangeText={setPassword} onSubmitEditing={signIn} />
        {!!error && <Text style={s.error}>{error}</Text>}
        <Pressable style={[s.button, busy && { opacity: 0.6 }]} onPress={signIn} disabled={busy}>
          <Text style={s.buttonText}>{busy ? 'Signing in…' : 'Sign in'}</Text>
        </Pressable>
      </View>
    </KeyboardAvoidingView>
  );
}

const s = StyleSheet.create({
  screen: { flex: 1, justifyContent: 'center', padding: 20, backgroundColor: '#173f5f' },
  card: { backgroundColor: '#fff', padding: 24, borderRadius: 8, borderTopWidth: 6, borderTopColor: '#4caf2a', gap: 14 },
  title: { fontSize: 26, fontWeight: '700', color: '#14283a' },
  input: { borderWidth: 1, borderColor: '#9fb0bd', borderRadius: 4, padding: 12, color: '#14283a' },
  button: { backgroundColor: '#173f5f', padding: 14, borderRadius: 4, alignItems: 'center' },
  buttonText: { color: '#fff', fontWeight: '600' },
  error: { color: '#a4161a' },
});