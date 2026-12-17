import sys
import re
import json
import warnings
import pandas as pd
import emoji
from collections import Counter

warnings.filterwarnings("ignore")

def parse_wa_chat(file_path):
    pattern = re.compile(
        r'^\[?(\d{1,2}[./-]\d{1,2}[./-]\d{2,4}),?\s+(\d{1,2}[:.]\d{2}(?:[:.]\d{2})?(?:\s?[APMapm]{2})?)\]?\s*(?:-\s)?([^:]+):\s(.*)$'
    )
    
    data = []
    with open(file_path, 'r', encoding='utf-8-sig') as f:
        for line in f:
            line = line.strip()
            match = pattern.match(line)
            if match:
                tanggal, waktu, pengirim, pesan = match.groups()
                if "<Media tidak disertakan>" not in pesan and "<Media omitted>" not in pesan and "Pesan ini dihapus" not in pesan:
                    data.append([tanggal, waktu, pengirim.strip(), pesan])
            else:
                if data:
                    data[-1][3] += " " + line

    if not data:
        return {"error": "Format chat tidak terbaca atau file kosong."}

    df = pd.DataFrame(data, columns=['tanggal', 'waktu', 'pengirim', 'pesan'])
    
    waktu_clean = df['waktu'].str.replace('.', ':', regex=False)
    df['datetime'] = pd.to_datetime(df['tanggal'] + ' ' + waktu_clean, dayfirst=True, format='mixed', errors='coerce')
    
    # 1. Total Pesan & Rentang Hari
    total_pesan = len(df)
    valid_dt = df['datetime'].dropna()
    if len(valid_dt) > 1:
        rentang_hari = max(1, (valid_dt.max() - valid_dt.min()).days + 1)
    else:
        rentang_hari = 1
    rata_pesan_harian = round(total_pesan / rentang_hari, 1)

    # 2. Siapa Paling Cerewet
    top_pengirim = df['pengirim'].value_counts().to_dict()
    
    # 3 & 4. Tukang Ngetik Panjang (Novelist) & Paling Singkat (Dry Texter)
    df['jumlah_kata'] = df['pesan'].apply(lambda x: len(x.split()))
    avg_kata_series = df.groupby('pengirim')['jumlah_kata'].mean().round(1)
    avg_kata = avg_kata_series.sort_values(ascending=False).to_dict()
    dry_texter = avg_kata_series.sort_values(ascending=True).to_dict()

    # 5, 6 & 7. Fast Response, Ghoster (Terlama Balas), dan Ice Breaker (Starter)
    df_sorted = df.dropna(subset=['datetime']).copy()
    fast_response = {}
    ghoster = {}
    starter_chat = {}

    if len(df_sorted) > 1:
        df_sorted['prev_pengirim'] = df_sorted['pengirim'].shift(1)
        df_sorted['selisih_menit'] = (df_sorted['datetime'] - df_sorted['datetime'].shift(1)).dt.total_seconds() / 60.0

        # Pergantian pengirim dengan jeda maksimal 6 jam (360 menit) untuk rata-rata balas
        balasan = df_sorted[(df_sorted['pengirim'] != df_sorted['prev_pengirim']) & (df_sorted['selisih_menit'] >= 0) & (df_sorted['selisih_menit'] <= 360)]
        if not balasan.empty:
            resp_mean = balasan.groupby('pengirim')['selisih_menit'].mean().round(1)
            fast_response = resp_mean.sort_values(ascending=True).to_dict()
            ghoster = resp_mean.sort_values(ascending=False).to_dict()

        # Pembuka obrolan setelah sepi >= 6 jam
        pembuka = df_sorted[(df_sorted['selisih_menit'] >= 360) | (df_sorted['selisih_menit'].isna())]
        starter_chat = pembuka['pengirim'].value_counts().to_dict()

    if not fast_response:
        fast_response = {k: 0 for k in list(top_pengirim.keys())[:4]}
    if not ghoster:
        ghoster = fast_response
    if not starter_chat:
        starter_chat = top_pengirim

    # 8. Tukang Spam / Double Text (Rekor pesan beruntun sendirian)
    df['grup_beruntun'] = (df['pengirim'] != df['pengirim'].shift(1)).cumsum()
    streak_df = df.groupby(['grup_beruntun', 'pengirim']).size().reset_index(name='jumlah_beruntun')
    max_streak = streak_df.groupby('pengirim')['jumlah_beruntun'].max().sort_values(ascending=False).to_dict()

    # 9. Jam Aktif & Duta Kalong (00:00 - 04:59 pagi)
    df['jam'] = df['waktu'].apply(lambda x: int(re.split('[:.]', x)[0]))
    jam_aktif = df['jam'].value_counts().sort_index().to_dict()
    jam_puncak = int(df['jam'].value_counts().idxmax())

    kalong_df = df[(df['jam'] >= 0) & (df['jam'] <= 4)]
    if not kalong_df.empty:
        duta_kalong = kalong_df['pengirim'].value_counts().to_dict()
    else:
        duta_kalong = {k: 0 for k in list(top_pengirim.keys())[:4]}

    # 10. Si Paling Penasaran (Jumlah tanda tanya '?')
    df['tanya'] = df['pesan'].apply(lambda x: x.count('?'))
    paling_penasaran = df.groupby('pengirim')['tanya'].sum().sort_values(ascending=False).to_dict()

    # 11. Tukang Gas / Ngegas (Kata ALL CAPS minimal 3 huruf + tanda seru '!')
    def hitung_ngegas(teks):
        caps = len(re.findall(r'\b[A-Z]{3,}\b', teks))
        seru = teks.count('!')
        return caps + seru

    df['ngegas'] = df['pesan'].apply(hitung_ngegas)
    tukang_ngegas = df.groupby('pengirim')['ngegas'].sum().sort_values(ascending=False).to_dict()

    # Stopwords umum untuk analisis kata
    stopwords = {
        'yang', 'dan', 'ini', 'itu', 'ada', 'bisa', 'mau', 'aja', 'udah', 'kalo', 'kalau',
        'sama', 'buat', 'dari', 'lagi', 'banget', 'juga', 'tapi', 'gitu', 'apa', 'iya',
        'nggak', 'gak', 'ga', 'nya', 'kan', 'dong', 'sih', 'nih', 'tuh', 'deh', 'kok',
        'biar', 'kayak', 'emang', 'bukan', 'jadi', 'akan', 'atau', 'pada', 'untuk', 'dengan'
    }

    # 12. Tanggal Paling Pecah (Historic Day)
    if not valid_dt.empty:
        df['tgl_str'] = valid_dt.dt.strftime('%d %b %Y')
        tgl_counts = df['tgl_str'].dropna().value_counts()
        tgl_pecah = tgl_counts.idxmax()
        tgl_pecah_jml = int(tgl_counts.max())
        
        teks_tgl_pecah = " ".join(df[df['tgl_str'] == tgl_pecah]['pesan'].tolist())
        kata_tgl = [k for k in re.findall(r'\b[a-zA-Z]{4,}\b', teks_tgl_pecah.lower()) if k not in stopwords]
        topik_tgl_pecah = [k for k, _ in Counter(kata_tgl).most_common(3)]
    else:
        tgl_pecah = "-"
        tgl_pecah_jml = 0
        topik_tgl_pecah = []

    # Hari Paling Ramai
    hari_indo = {0: 'Senin', 1: 'Selasa', 2: 'Rabu', 3: 'Kamis', 4: 'Jumat', 5: 'Sabtu', 6: 'Minggu'}
    if not valid_dt.empty:
        hari_puncak_num = valid_dt.dt.day_of_week.value_counts().idxmax()
        hari_puncak = hari_indo.get(hari_puncak_num, 'Sabtu')
    else:
        hari_puncak = 'Sabtu'
    
    # 13. Penghitung Ketawa ("wkwk" / "haha") per orang
    df['jumlah_ketawa'] = df['pesan'].str.lower().apply(
        lambda x: len(re.findall(r'(wk+|ha(ha)+|kwk+)', x))
    )
    tukang_ketawa = df.groupby('pengirim')['jumlah_ketawa'].sum().sort_values(ascending=False).to_dict()

    # 14. Top 5 Emoji
    semua_teks = " ".join(df['pesan'].tolist())
    skin_tones = {'🏻', '🏼', '🏽', '🏾', '🏿'}
    daftar_emoji = [c for c in semua_teks if c in emoji.EMOJI_DATA and c not in skin_tones]
    top_emoji = dict(Counter(daftar_emoji).most_common(5))

    # 15. Kamus Kata Keseluruhan
    kata_kata = re.findall(r'\b[a-zA-Z]{4,}\b', semua_teks.lower())
    kata_bersih = [k for k in kata_kata if k not in stopwords]
    top_kata = dict(Counter(kata_bersih).most_common(5))

    hasil = {
        "status": "sukses",
        "total_pesan": total_pesan,
        "rentang_hari": rentang_hari,
        "rata_pesan_harian": rata_pesan_harian,
        "top_pengirim": top_pengirim,
        "avg_kata": avg_kata,
        "dry_texter": dry_texter,
        "fast_response": fast_response,
        "ghoster": ghoster,
        "starter_chat": starter_chat,
        "max_streak": max_streak,
        "duta_kalong": duta_kalong,
        "paling_penasaran": paling_penasaran,
        "tukang_ngegas": tukang_ngegas,
        "tgl_pecah": tgl_pecah,
        "tgl_pecah_jml": tgl_pecah_jml,
        "topik_tgl_pecah": topik_tgl_pecah,
        "jam_puncak": jam_puncak,
        "hari_puncak": hari_puncak,
        "distribusi_jam": jam_aktif,
        "tukang_ketawa": tukang_ketawa,
        "top_emoji": top_emoji,
        "top_kata": top_kata
    }
    return hasil

if __name__ == "__main__":
    if len(sys.argv) < 2:
        print(json.dumps({"error": "File path tidak diberikan"}))
    else:
        hasil_analisis = parse_wa_chat(sys.argv[1])
        print(json.dumps(hasil_analisis, ensure_ascii=False))