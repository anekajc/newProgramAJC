<?php

namespace App\Traits;

use Illuminate\Support\Facades\DB;

// Query Informasi Barang, dipakai bersama oleh:
//   - Report > Stock > Informasi Barang (Report/LaporanStockInformasiBarangController, dbmenureportweb 040709)
//   - Gudang > Informasi Barang         (Gudang/InformasiBarangController, DBMENUWEB 0607)
// Disalin dari newSML LaporanStockInformasiBarangController (2026-12-22). Bedanya: di newSML stock
// dikunci ke gudang GSML3 & GMPL; di sini stock hanya dari SATU gudang pilihan user (default GSML3).
// Out PO & Out SO tetap total semua gudang (dokumennya tidak per gudang), sama seperti query asal.
trait InformasiBarangTrait {

  // Gudang yang boleh dipilih di dropdown: gudang aktif, bukan gudang takeinout
  // (gudang takeinout memang dikecualikan oleh query stock).
  public function listGudangInformasiBarang() {
    return DB::connection('SML')->select("
      select KODEGDG, NAMA
      from DBGUDANG
      where isnull(IsAktif,0)=1 and isnull(istakeinout,0)=0
      order by KODEGDG
    ");
  }

  // Kode gudang dari request, divalidasi ke daftar gudang di atas. Kosong / tidak dikenal = GSML3.
  public function gudangInformasiBarang($kodegdg) {
    $kodegdg = trim((string) $kodegdg);
    foreach ($this->listGudangInformasiBarang() as $g) {
      if (strcasecmp(trim($g->KODEGDG), $kodegdg) === 0) { return trim($g->KODEGDG); }
    }
    return 'GSML3';
  }

  // Stock    = saldo awal Januari + mutasi 1 Jan s/d @tgl, hanya gudang @gdg (bukan gudang takeinout)
  // Out PO   = sisa PO yang sudah otorisasi penuh (tahun > 2019) dalam satuan 1
  // Out SO   = sisa SO yang sudah otorisasi penuh dalam satuan 1
  // Qnt1Fiktif (Stock Marketing) = Stock + Out PO - Out SO
  // Barang jasa (IsJasa=1) tidak ditampilkan. @tgl = hari ini (jam server SQL).
  //
  // 2026-12-23 dipercepat (hasil identik dengan query newSML -- dibandingkan baris per baris
  // untuk GSML3 & GMPL): dulu satu query besar, di SQL Server 2008 R2 rencana eksekusinya buruk
  // (±48 dtk di server) padahal tiap bagian hanya ±1 dtk. Sekarang Out PO / Out SO / Stock
  // dihitung dulu ke tabel sementara (#ibPO, #ibSO, #ibStock) lalu digabung. year(Tanggal)
  // diganti rentang tanggal 1 Jan s/d @tgl (hasil sama, bisa pakai index). Semua tabel
  // WITH (NOLOCK): DBSMLNEW dipakai bersama transaksi lain (mis. update dbSPBDet) -- tanpa
  // NOLOCK query ini menunggu lock transaksi itu dan bisa sampai timeout (error 500).
  public function queryInformasiBarang($kodegdg) {
    return DB::connection('SML')->select("
SET NOCOUNT ON

declare @tgl DateTime, @gdg varchar(50), @awal DateTime
set @tgl=GETDATE()
set @gdg=?
set @awal=cast(cast(year(@tgl) as varchar(4))+'0101' as datetime)

if object_id('tempdb..#ibPO') is not null drop table #ibPO
if object_id('tempdb..#ibSO') is not null drop table #ibSO
if object_id('tempdb..#ibStock') is not null drop table #ibStock

-- Out PO: sisa PO otorisasi penuh (tahun > 2019), satuan 1
select A.KodeBrg,
       sum((((A.Qnt*A.Isi)+ISNULL(A.Tolerate,0))-(A.QntBatal*isi)) - Isnull(B.QntSat1,0)) QNTOS
into #ibPO
from DBO.dbPODet A WITH (NOLOCK)
left outer join (select A.NOPO, A.UrutPO, A.KodeBrg,
                        sum((A.QntTerima*A.ISI)-(A.QntReject*A.Isi)) QntSat1
                 from dbBeliDet A WITH (NOLOCK)
                 left outer join dbbeli B WITH (NOLOCK) on A.nobukti=b.nobukti
                 where NOPO<>'-'
                 and case when A.nobukti like '%SML%' then
                       case when B.TANGGAL <='01/31/2024' then 1 when ISNULL(B.pJasa,0)=1 then 1 else isnull(pQC,0) End
                     else 1 End =1
                 group by NOPO, UrutPO, KodeBrg) B on B.NOPO=A.NoBukti and B.UrutPO=A.Urut
Left Outer join DBO.DBBARANG C WITH (NOLOCK) on a.KODEBRG=C.KODEBRG
Left outer join DBPO D WITH (NOLOCK) on a.NOBUKTI=D.NOBUKTI
where (((A.Qnt*A.Isi)+ISNULL(A.Tolerate,0))-(A.QntBatal*isi)) - isnull(B.QntSat1,0)>0
and Cast(Case when Case when D.IsOtorisasi1=1 then 1 else 0 end+
                   Case when D.IsOtorisasi2=1 then 1 else 0 end+
                   Case when D.IsOtorisasi3=1 then 1 else 0 end+
                   Case when D.IsOtorisasi4=1 then 1 else 0 end+
                   Case when D.IsOtorisasi5=1 then 1 else 0 end=D.MaxOL then 0
         else 1 end As Bit)=0
and year(D.TANGGAL)>2019
group by A.KodeBrg, c.ISI2

-- Out SO: sisa SO otorisasi penuh, satuan 1
select s.kodebrg, SUM(ISNULL(s.qnt1outso,0)) qnt1outso
into #ibSO
from (select A.KodeBrg, A.NOBUKTI, A.URUT,
             (A.Qnt-
              case when a.NOSAT=1 then ISnull(A.QNTBATAL,0)
                   when a.NOSAT=2 then ISNULL(a.QNTBATAL,0) * d.ISI2
                   when a.nosat=3 then isnull(a.qntbatal,0) * d.ISI3 end)-
             isnull(C.QntSPP,0)+Isnull(m4.QNT1RSPB,0) Qnt1OutSo
      from dbo.DBSODET A with(nolock)
      Left Outer join dbo.DBSO B WITH (NOLOCK) on b.NOBUKTI=A.NOBUKTI
      left outer join (select NoSo, UrutSo, sum(Qnt) QntSPP
                       from dbo.dbSPBDet WITH (NOLOCK)
                       group by NoSO, UrutSO) C on C.NoSO=A.NoBukti and C.UrutSo=A.Urut
      left outer join (SELECT b.NoSo, B.UrutSo, SUM(ISNULL(A.QNT,0)) QNT1RSPB
                       FROM dbo.DBRSPBDet A WITH (NOLOCK)
                       LEFT OUTER JOIN dbo.dbSPBDet B WITH (NOLOCK) ON A.NoSPB=B.NoBukti AND A.UrutSPB=B.Urut
                       GROUP BY b.NoSo, B.UrutSo) M4 ON A.NOBUKTI=M4.NoSO AND A.URUT=M4.UrutSO
      Left Outer join dbo.DBBARANG D WITH (NOLOCK) on D.KODEBRG=A.KODEBRG
      where (A.Qnt-ISnull(A.QNTBATAL,0))-isnull(C.QntSPP,0)+Isnull(m4.QNT1RSPB,0)>0
      and Cast(Case when Case when b.IsOtorisasi1=1 then 1 else 0 end+
                         Case when b.IsOtorisasi2=1 then 1 else 0 end+
                         Case when b.IsOtorisasi3=1 then 1 else 0 end+
                         Case when b.IsOtorisasi4=1 then 1 else 0 end+
                         Case when b.IsOtorisasi5=1 then 1 else 0 end=b.MaxOL then 0
               else 1 end As Bit)=0
     ) s
group by s.KODEBRG

-- Stock gudang @gdg: saldo awal Januari + mutasi 1 Jan s/d @tgl (bukan gudang takeinout)
select x.KODEBRG, sum(SaldoQnt) SaldoQnt
into #ibStock
from (select KodeBrg, sum(QNTAWAL) SaldoQnt
      from dbStockBrg WITH (NOLOCK)
      where Tahun=year(@tgl) and Bulan=1
      and KodeGdg=@gdg and KODEGDG not in (SELECT KODEGDG FROM DBGUDANG WITH (NOLOCK) WHERE istakeinout=1)
      group by KODEBRG
      union all
      select KodeBrg, SUM(QntDb)-SUM(QntCr) SaldoQnt
      from vwKartuStock WITH (NOLOCK)
      where Tanggal>=@awal and Tanggal<=@tgl
      and Tipe not in ('AWL')
      and KodeGdg=@gdg and KODEGDG not in (SELECT KODEGDG FROM DBGUDANG WITH (NOLOCK) WHERE istakeinout=1)
      group by KodeBrg, KodeGdg
     ) X
left outer join DBBARANG z WITH (NOLOCK) on x.KODEBRG=z.KODEBRG
where z.ISAKTIF=1
group by X.KodeBrg

select B.KODEBRG, B.NamaBrg NamaBrgx, B.qntmin, c.NAMAMERK, isnull(B.SKU,'') SKU, B.PartNumber, b.sat1,
       ISNULL(c1.SaldoQnt,0) SALDOQNT,
       isnull(F.QNTOS,0) Qnt1outPO,
       isnull(G.Qnt1OutSo,0) Qnt1OutSO,
       ISNULL(c1.SaldoQnt,0)+isnull(F.QNTOS,0)-ISnull(G.Qnt1OutSo,0) Qnt1Fiktif, isnull(b.lokasi,'') lokasi,
       case when B.qntmin > ISNULL(c1.SaldoQnt,0)+isnull(F.QNTOS,0)-ISnull(G.Qnt1OutSo,0) then 'Y' else 'N' End KetW,
       isnull(B.Mlokasi,'') Mlokasi
from DBO.DBBARANG B WITH (NOLOCK)
left outer join #ibPO F on B.kodebrg = F.kodebrg
left outer join #ibSO G on B.KODEBRG = G.KodeBrg
left outer join DBO.dbMerk C WITH (NOLOCK) on B.kodeMerk = C.KodeMerk
left outer join #ibStock c1 on b.KODEBRG = c1.KODEBRG
where B.isaktif=1
and (ISNULL(c1.SaldoQnt,0)<>0 or isnull(F.QNTOS,0)<>0 or G.Qnt1OutSo<>0
     or (ISNULL(c1.SaldoQnt,0)+isnull(F.QNTOS,0)-ISnull(G.Qnt1OutSo,0)<>0))
and isnull(B.IsJasa,0)=0
group by B.KODEBRG, B.NamaBrg, B.qntmin,
         F.QntOS, G.Qnt1OutSo, c.NAMAMERK, b.PartNumber, B.Mlokasi, c1.SaldoQnt, b.lokasi, b.sku, b.sat1
order by B.KODEBRG, B.NamaBrg

drop table #ibPO
drop table #ibSO
drop table #ibStock
", [$kodegdg]);
  }
}
