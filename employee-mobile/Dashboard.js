import { useCallback, useEffect, useState } from 'react';
import { ScrollView, View, Text, Pressable, RefreshControl, StyleSheet } from 'react-native';

export default function Dashboard({ api, employee, onSignOut }) {
  const [data, setData] = useState(null);
  const [error, setError] = useState('');
  const [loading, setLoading] = useState(false);

  const load = useCallback(async () => {
    setLoading(true);
    setError('');
    try {
      setData(await api('dashboard'));
    } catch (e) {
      if (e.status === 401) return onSignOut();
      setError(e.message);
    } finally {
      setLoading(false);
    }
  }, []);

  useEffect(() => { load(); }, [load]);

  const Tile = ({ label, value }) => (
    <View style={s.tile}>
      <Text style={s.number}>{value}</Text>
      <Text style={s.muted}>{label}</Text>
    </View>
  );

  return (
    <ScrollView style={s.screen} contentContainerStyle={s.content}
      refreshControl={<RefreshControl refreshing={loading} onRefresh={load} />}>
      <Text style={s.title}>Hi, {employee.name}</Text>
      {!!error && <Text style={s.error}>{error} Pull down to try again.</Text>}

      {data && (
        <>
          <View style={s.card}>
            <Text style={s.heading}>Today's punches</Text>
            {data.today.length === 0 && <Text style={s.muted}>No punches yet today.</Text>}
            {data.today.map((p, i) => (
              <View key={i} style={s.row}><Text>{p.type}</Text><Text>{p.time}</Text></View>
            ))}
          </View>

          <Text style={s.heading}>This month</Text>
          <View style={s.tiles}>
            <Tile label="Present" value={data.month.present} />
            <Tile label="Absent" value={data.month.absent} />
          </View>

          <Text style={s.heading}>Leave balance</Text>
          <View style={s.tiles}>
            <Tile label="Medical" value={data.leave.medical} />
            <Tile label="Casual" value={data.leave.casual} />
          </View>

          <View style={s.card}>
            <Text style={s.heading}>Recent attendance</Text>
            {data.recent.length === 0 && <Text style={s.muted}>No attendance records yet.</Text>}
            {data.recent.map((a, i) => (
              <View key={i} style={s.row}>
                <Text style={s.cell}>{a.date}</Text>
                <Text style={s.cell}>{a.status}</Text>
                <Text>{a.hours}</Text>
              </View>
            ))}
          </View>
        </>
      )}

      <Pressable style={s.button} onPress={onSignOut}>
        <Text style={s.buttonText}>Sign out</Text>
      </Pressable>
    </ScrollView>
  );
}

const s = StyleSheet.create({
  screen: { flex: 1, backgroundColor: '#e8eef2' },
  content: { padding: 16, paddingTop: 56, paddingBottom: 40, gap: 12 },
  title: { fontSize: 24, fontWeight: '700', color: '#14283a' },
  heading: { fontSize: 16, fontWeight: '700', color: '#14283a' },
  card: { backgroundColor: '#fff', borderRadius: 8, padding: 16, gap: 10 },
  tiles: { flexDirection: 'row', gap: 12 },
  tile: { flex: 1, backgroundColor: '#fff', borderRadius: 8, padding: 16, borderTopWidth: 4, borderTopColor: '#4caf2a' },
  number: { fontSize: 28, fontWeight: '700', color: '#173f5f' },
  row: { flexDirection: 'row', justifyContent: 'space-between' },
  cell: { flex: 1 },
  muted: { color: '#5a6b78' },
  error: { color: '#a4161a' },
  button: { backgroundColor: '#173f5f', padding: 14, borderRadius: 6, alignItems: 'center' },
  buttonText: { color: '#fff', fontWeight: '600' },
});