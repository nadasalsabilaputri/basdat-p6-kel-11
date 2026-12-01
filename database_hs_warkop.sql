--
-- PostgreSQL database dump
--

\restrict brqCvYGcZpA2mOj5BRhWgSjI4HIUxygQkTIDKXwx5L4nCah0k1ahNNXfrb7WE37

-- Dumped from database version 18.6
-- Dumped by pg_dump version 18.6

-- Started on 2026-11-29 23:32:04

SET statement_timeout = 0;
SET lock_timeout = 0;
SET idle_in_transaction_session_timeout = 0;
SET transaction_timeout = 0;
SET client_encoding = 'UTF8';
SET standard_conforming_strings = on;
SELECT pg_catalog.set_config('search_path', '', false);
SET check_function_bodies = false;
SET xmloption = content;
SET client_min_messages = warning;
SET row_security = off;

DROP DATABASE database_hs_warkop;
--
-- TOC entry 5134 (class 1262 OID 16764)
-- Name: database_hs_warkop; Type: DATABASE; Schema: -; Owner: -
--

CREATE DATABASE database_hs_warkop WITH TEMPLATE = template0 ENCODING = 'UTF8' LOCALE_PROVIDER = libc LOCALE = 'English_United States.1252';


\unrestrict brqCvYGcZpA2mOj5BRhWgSjI4HIUxygQkTIDKXwx5L4nCah0k1ahNNXfrb7WE37
\connect database_hs_warkop
\restrict brqCvYGcZpA2mOj5BRhWgSjI4HIUxygQkTIDKXwx5L4nCah0k1ahNNXfrb7WE37

SET statement_timeout = 0;
SET lock_timeout = 0;
SET idle_in_transaction_session_timeout = 0;
SET transaction_timeout = 0;
SET client_encoding = 'UTF8';
SET standard_conforming_strings = on;
SELECT pg_catalog.set_config('search_path', '', false);
SET check_function_bodies = false;
SET xmloption = content;
SET client_min_messages = warning;
SET row_security = off;

SET default_tablespace = '';

SET default_table_access_method = heap;

--
-- TOC entry 234 (class 1259 OID 18239)
-- Name: bahan_baku; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.bahan_baku (
    id_bahan integer NOT NULL,
    nama_bahan character varying(50) NOT NULL,
    kategori character varying(10) NOT NULL,
    satuan character varying(15) NOT NULL,
    CONSTRAINT chk_bahan_kategori CHECK (((kategori)::text = ANY ((ARRAY['Kering'::character varying, 'Segar'::character varying])::text[])))
);


--
-- TOC entry 233 (class 1259 OID 18238)
-- Name: bahan_baku_id_bahan_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.bahan_baku_id_bahan_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- TOC entry 5135 (class 0 OID 0)
-- Dependencies: 233
-- Name: bahan_baku_id_bahan_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.bahan_baku_id_bahan_seq OWNED BY public.bahan_baku.id_bahan;


--
-- TOC entry 220 (class 1259 OID 18106)
-- Name: cabang; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.cabang (
    id_cabang integer NOT NULL,
    nama_cabang character varying(50) NOT NULL,
    alamat character varying(150),
    tipe character varying(10) DEFAULT 'Reguler'::character varying NOT NULL,
    CONSTRAINT chk_cabang_tipe CHECK (((tipe)::text = ANY ((ARRAY['Reguler'::character varying, 'Ber-AC'::character varying])::text[])))
);


--
-- TOC entry 219 (class 1259 OID 18105)
-- Name: cabang_id_cabang_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.cabang_id_cabang_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- TOC entry 5136 (class 0 OID 0)
-- Dependencies: 219
-- Name: cabang_id_cabang_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.cabang_id_cabang_seq OWNED BY public.cabang.id_cabang;


--
-- TOC entry 232 (class 1259 OID 18215)
-- Name: detail_pesanan; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.detail_pesanan (
    id_detail integer NOT NULL,
    id_pesanan integer NOT NULL,
    id_menu integer NOT NULL,
    jumlah integer NOT NULL,
    subtotal numeric(12,2) NOT NULL,
    CONSTRAINT chk_detail_jumlah CHECK ((jumlah > 0)),
    CONSTRAINT chk_detail_subtotal CHECK ((subtotal >= (0)::numeric))
);


--
-- TOC entry 231 (class 1259 OID 18214)
-- Name: detail_pesanan_id_detail_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.detail_pesanan_id_detail_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- TOC entry 5137 (class 0 OID 0)
-- Dependencies: 231
-- Name: detail_pesanan_id_detail_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.detail_pesanan_id_detail_seq OWNED BY public.detail_pesanan.id_detail;


--
-- TOC entry 222 (class 1259 OID 18120)
-- Name: karyawan; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.karyawan (
    id_karyawan integer NOT NULL,
    nama character varying(50) NOT NULL,
    jabatan character varying(30),
    tanggal_bergabung date,
    id_atasan integer
);


--
-- TOC entry 221 (class 1259 OID 18119)
-- Name: karyawan_id_karyawan_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.karyawan_id_karyawan_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- TOC entry 5138 (class 0 OID 0)
-- Dependencies: 221
-- Name: karyawan_id_karyawan_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.karyawan_id_karyawan_seq OWNED BY public.karyawan.id_karyawan;


--
-- TOC entry 227 (class 1259 OID 18166)
-- Name: makanan; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.makanan (
    id_menu integer NOT NULL,
    kategori_makanan character varying(30)
);


--
-- TOC entry 226 (class 1259 OID 18156)
-- Name: menu; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.menu (
    id_menu integer NOT NULL,
    nama_menu character varying(50) NOT NULL,
    harga_standar numeric(10,2) NOT NULL,
    CONSTRAINT chk_menu_harga CHECK ((harga_standar >= (0)::numeric))
);


--
-- TOC entry 225 (class 1259 OID 18155)
-- Name: menu_id_menu_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.menu_id_menu_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- TOC entry 5139 (class 0 OID 0)
-- Dependencies: 225
-- Name: menu_id_menu_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.menu_id_menu_seq OWNED BY public.menu.id_menu;


--
-- TOC entry 228 (class 1259 OID 18177)
-- Name: minuman; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.minuman (
    id_menu integer NOT NULL,
    suhu_penyajian character varying(10),
    CONSTRAINT chk_minuman_suhu CHECK (((suhu_penyajian)::text = ANY ((ARRAY['Panas'::character varying, 'Dingin'::character varying])::text[])))
);


--
-- TOC entry 224 (class 1259 OID 18134)
-- Name: penempatan; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.penempatan (
    id_penempatan integer NOT NULL,
    id_karyawan integer NOT NULL,
    id_cabang integer NOT NULL,
    tanggal_mulai date NOT NULL,
    tanggal_selesai date,
    CONSTRAINT chk_penempatan_tanggal CHECK (((tanggal_selesai IS NULL) OR (tanggal_selesai >= tanggal_mulai)))
);


--
-- TOC entry 223 (class 1259 OID 18133)
-- Name: penempatan_id_penempatan_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.penempatan_id_penempatan_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- TOC entry 5140 (class 0 OID 0)
-- Dependencies: 223
-- Name: penempatan_id_penempatan_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.penempatan_id_penempatan_seq OWNED BY public.penempatan.id_penempatan;


--
-- TOC entry 238 (class 1259 OID 18260)
-- Name: pengadaan; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.pengadaan (
    id_pengadaan integer NOT NULL,
    id_bahan integer NOT NULL,
    id_supplier integer NOT NULL,
    id_cabang integer NOT NULL,
    tanggal_pengadaan date NOT NULL,
    sumber character varying(10) NOT NULL,
    jumlah numeric(10,2) NOT NULL,
    CONSTRAINT chk_pengadaan_jumlah CHECK ((jumlah > (0)::numeric)),
    CONSTRAINT chk_pengadaan_sumber CHECK (((sumber)::text = ANY ((ARRAY['Terpusat'::character varying, 'Mandiri'::character varying])::text[])))
);


--
-- TOC entry 237 (class 1259 OID 18259)
-- Name: pengadaan_id_pengadaan_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.pengadaan_id_pengadaan_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- TOC entry 5141 (class 0 OID 0)
-- Dependencies: 237
-- Name: pengadaan_id_pengadaan_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.pengadaan_id_pengadaan_seq OWNED BY public.pengadaan.id_pengadaan;


--
-- TOC entry 230 (class 1259 OID 18190)
-- Name: pesanan; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.pesanan (
    id_pesanan integer NOT NULL,
    id_cabang integer NOT NULL,
    id_karyawan integer NOT NULL,
    waktu_pesan timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    total_bayar numeric(12,2) DEFAULT 0 NOT NULL,
    CONSTRAINT chk_pesanan_total CHECK ((total_bayar >= (0)::numeric))
);


--
-- TOC entry 229 (class 1259 OID 18189)
-- Name: pesanan_id_pesanan_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.pesanan_id_pesanan_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- TOC entry 5142 (class 0 OID 0)
-- Dependencies: 229
-- Name: pesanan_id_pesanan_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.pesanan_id_pesanan_seq OWNED BY public.pesanan.id_pesanan;


--
-- TOC entry 236 (class 1259 OID 18251)
-- Name: supplier; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.supplier (
    id_supplier integer NOT NULL,
    nama_supplier character varying(50) NOT NULL,
    jenis_bahan character varying(30)
);


--
-- TOC entry 235 (class 1259 OID 18250)
-- Name: supplier_id_supplier_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.supplier_id_supplier_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- TOC entry 5143 (class 0 OID 0)
-- Dependencies: 235
-- Name: supplier_id_supplier_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.supplier_id_supplier_seq OWNED BY public.supplier.id_supplier;


--
-- TOC entry 4913 (class 2604 OID 18242)
-- Name: bahan_baku id_bahan; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.bahan_baku ALTER COLUMN id_bahan SET DEFAULT nextval('public.bahan_baku_id_bahan_seq'::regclass);


--
-- TOC entry 4904 (class 2604 OID 18109)
-- Name: cabang id_cabang; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.cabang ALTER COLUMN id_cabang SET DEFAULT nextval('public.cabang_id_cabang_seq'::regclass);


--
-- TOC entry 4912 (class 2604 OID 18218)
-- Name: detail_pesanan id_detail; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.detail_pesanan ALTER COLUMN id_detail SET DEFAULT nextval('public.detail_pesanan_id_detail_seq'::regclass);


--
-- TOC entry 4906 (class 2604 OID 18123)
-- Name: karyawan id_karyawan; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.karyawan ALTER COLUMN id_karyawan SET DEFAULT nextval('public.karyawan_id_karyawan_seq'::regclass);


--
-- TOC entry 4908 (class 2604 OID 18159)
-- Name: menu id_menu; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.menu ALTER COLUMN id_menu SET DEFAULT nextval('public.menu_id_menu_seq'::regclass);


--
-- TOC entry 4907 (class 2604 OID 18137)
-- Name: penempatan id_penempatan; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.penempatan ALTER COLUMN id_penempatan SET DEFAULT nextval('public.penempatan_id_penempatan_seq'::regclass);


--
-- TOC entry 4915 (class 2604 OID 18263)
-- Name: pengadaan id_pengadaan; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.pengadaan ALTER COLUMN id_pengadaan SET DEFAULT nextval('public.pengadaan_id_pengadaan_seq'::regclass);


--
-- TOC entry 4909 (class 2604 OID 18193)
-- Name: pesanan id_pesanan; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.pesanan ALTER COLUMN id_pesanan SET DEFAULT nextval('public.pesanan_id_pesanan_seq'::regclass);


--
-- TOC entry 4914 (class 2604 OID 18254)
-- Name: supplier id_supplier; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.supplier ALTER COLUMN id_supplier SET DEFAULT nextval('public.supplier_id_supplier_seq'::regclass);


--
-- TOC entry 5124 (class 0 OID 18239)
-- Dependencies: 234
-- Data for Name: bahan_baku; Type: TABLE DATA; Schema: public; Owner: -
--

INSERT INTO public.bahan_baku VALUES (1, 'Beras', 'Kering', 'Kg');
INSERT INTO public.bahan_baku VALUES (2, 'Mie', 'Kering', 'Bungkus');
INSERT INTO public.bahan_baku VALUES (3, 'Biji Kopi', 'Kering', 'Kg');
INSERT INTO public.bahan_baku VALUES (4, 'Telur', 'Segar', 'Butir');
INSERT INTO public.bahan_baku VALUES (5, 'Susu', 'Segar', 'Liter');


--
-- TOC entry 5110 (class 0 OID 18106)
-- Dependencies: 220
-- Data for Name: cabang; Type: TABLE DATA; Schema: public; Owner: -
--

INSERT INTO public.cabang VALUES (1, 'HS Bateng', 'Bogor, Jawa Barat', 'Reguler');
INSERT INTO public.cabang VALUES (2, 'HS Central', 'Bogor, Jawa Barat', 'Reguler');
INSERT INTO public.cabang VALUES (3, 'HS Space', 'Bogor, Jawa Barat', 'Reguler');
INSERT INTO public.cabang VALUES (4, 'HS Balebak', 'Bogor, Jawa Barat', 'Reguler');
INSERT INTO public.cabang VALUES (5, 'HS Rumah', 'Bogor, Jawa Barat', 'Ber-AC');


--
-- TOC entry 5122 (class 0 OID 18215)
-- Dependencies: 232
-- Data for Name: detail_pesanan; Type: TABLE DATA; Schema: public; Owner: -
--

INSERT INTO public.detail_pesanan VALUES (1, 1, 1, 1, 18000.00);
INSERT INTO public.detail_pesanan VALUES (2, 2, 2, 2, 34000.00);
INSERT INTO public.detail_pesanan VALUES (3, 3, 6, 2, 16000.00);
INSERT INTO public.detail_pesanan VALUES (4, 4, 7, 3, 18000.00);
INSERT INTO public.detail_pesanan VALUES (6, 6, 3, 1, 16000.00);
INSERT INTO public.detail_pesanan VALUES (7, 6, 10, 1, 13000.00);
INSERT INTO public.detail_pesanan VALUES (8, 6, 2, 1, 18000.00);
INSERT INTO public.detail_pesanan VALUES (9, 7, 2, 1, 17000.00);
INSERT INTO public.detail_pesanan VALUES (10, 7, 3, 1, 15000.00);
INSERT INTO public.detail_pesanan VALUES (11, 7, 10, 1, 12000.00);
INSERT INTO public.detail_pesanan VALUES (13, 9, 9, 2, 20000.00);


--
-- TOC entry 5112 (class 0 OID 18120)
-- Dependencies: 222
-- Data for Name: karyawan; Type: TABLE DATA; Schema: public; Owner: -
--

INSERT INTO public.karyawan VALUES (1, 'Andi Pratama', 'Owner', '2018-01-10', NULL);
INSERT INTO public.karyawan VALUES (2, 'Budi Santoso', 'Manajer Keuangan', '2018-02-15', 1);
INSERT INTO public.karyawan VALUES (3, 'Rizky Firmansyah', 'Manajer Area', '2018-03-10', 1);
INSERT INTO public.karyawan VALUES (4, 'Dedi Kurniawan', 'Kepala Gudang', '2018-04-05', 3);
INSERT INTO public.karyawan VALUES (5, 'Agus Setiawan', 'Kepala Cabang', '2018-05-01', 3);
INSERT INTO public.karyawan VALUES (6, 'Putri Anggraini', 'Karyawan', '2023-01-10', 5);
INSERT INTO public.karyawan VALUES (7, 'Rahmat Hidayat', 'Karyawan', '2023-02-01', 3);
INSERT INTO public.karyawan VALUES (8, 'Sari Wulandari', 'Karyawan', '2022-06-01', 3);
INSERT INTO public.karyawan VALUES (9, 'Bagas Saputra', 'Karyawan', '2023-05-01', 3);
INSERT INTO public.karyawan VALUES (10, 'Intan Permata', 'Karyawan', '2024-01-08', 3);
INSERT INTO public.karyawan VALUES (13, 'Dian Sastro', 'Karyawan', '2026-11-29', 3);


--
-- TOC entry 5117 (class 0 OID 18166)
-- Dependencies: 227
-- Data for Name: makanan; Type: TABLE DATA; Schema: public; Owner: -
--

INSERT INTO public.makanan VALUES (1, 'Makanan Berat');
INSERT INTO public.makanan VALUES (2, 'Makanan Berat');
INSERT INTO public.makanan VALUES (3, 'Makanan Ringan');
INSERT INTO public.makanan VALUES (4, 'Makanan Ringan');
INSERT INTO public.makanan VALUES (5, 'Makanan Ringan');


--
-- TOC entry 5116 (class 0 OID 18156)
-- Dependencies: 226
-- Data for Name: menu; Type: TABLE DATA; Schema: public; Owner: -
--

INSERT INTO public.menu VALUES (1, 'Nasi Goreng', 18000.00);
INSERT INTO public.menu VALUES (2, 'Mie Goreng', 17000.00);
INSERT INTO public.menu VALUES (3, 'Roti Bakar', 15000.00);
INSERT INTO public.menu VALUES (4, 'Pisang Goreng', 12000.00);
INSERT INTO public.menu VALUES (5, 'Kentang Goreng', 15000.00);
INSERT INTO public.menu VALUES (6, 'Kopi Hitam', 8000.00);
INSERT INTO public.menu VALUES (7, 'Es Teh Manis', 6000.00);
INSERT INTO public.menu VALUES (8, 'Kopi Susu', 12000.00);
INSERT INTO public.menu VALUES (9, 'Es Jeruk', 10000.00);
INSERT INTO public.menu VALUES (10, 'Cokelat Panas', 12000.00);


--
-- TOC entry 5118 (class 0 OID 18177)
-- Dependencies: 228
-- Data for Name: minuman; Type: TABLE DATA; Schema: public; Owner: -
--

INSERT INTO public.minuman VALUES (6, 'Panas');
INSERT INTO public.minuman VALUES (7, 'Dingin');
INSERT INTO public.minuman VALUES (8, 'Dingin');
INSERT INTO public.minuman VALUES (9, 'Dingin');
INSERT INTO public.minuman VALUES (10, 'Panas');


--
-- TOC entry 5114 (class 0 OID 18134)
-- Dependencies: 224
-- Data for Name: penempatan; Type: TABLE DATA; Schema: public; Owner: -
--

INSERT INTO public.penempatan VALUES (1, 5, 1, '2018-05-01', NULL);
INSERT INTO public.penempatan VALUES (2, 6, 1, '2023-01-10', NULL);
INSERT INTO public.penempatan VALUES (3, 7, 2, '2023-02-01', NULL);
INSERT INTO public.penempatan VALUES (4, 8, 2, '2022-06-01', '2023-03-14');
INSERT INTO public.penempatan VALUES (6, 9, 4, '2023-05-01', NULL);
INSERT INTO public.penempatan VALUES (7, 10, 5, '2024-01-08', NULL);
INSERT INTO public.penempatan VALUES (9, 8, 5, '2023-06-20', NULL);
INSERT INTO public.penempatan VALUES (14, 13, 2, '2026-11-29', '2026-12-09');


--
-- TOC entry 5128 (class 0 OID 18260)
-- Dependencies: 238
-- Data for Name: pengadaan; Type: TABLE DATA; Schema: public; Owner: -
--

INSERT INTO public.pengadaan VALUES (1, 1, 1, 1, '2026-11-01', 'Terpusat', 25.00);
INSERT INTO public.pengadaan VALUES (2, 2, 2, 2, '2026-11-02', 'Terpusat', 50.00);
INSERT INTO public.pengadaan VALUES (3, 3, 3, 3, '2026-11-03', 'Terpusat', 10.00);
INSERT INTO public.pengadaan VALUES (4, 4, 4, 4, '2026-11-04', 'Mandiri', 100.00);
INSERT INTO public.pengadaan VALUES (5, 5, 5, 5, '2026-11-05', 'Mandiri', 20.00);


--
-- TOC entry 5120 (class 0 OID 18190)
-- Dependencies: 230
-- Data for Name: pesanan; Type: TABLE DATA; Schema: public; Owner: -
--

INSERT INTO public.pesanan VALUES (1, 1, 6, '2026-11-01 09:00:00', 18000.00);
INSERT INTO public.pesanan VALUES (2, 2, 7, '2026-11-01 10:15:00', 34000.00);
INSERT INTO public.pesanan VALUES (3, 3, 8, '2026-11-02 13:00:00', 16000.00);
INSERT INTO public.pesanan VALUES (4, 4, 9, '2026-11-02 15:30:00', 18000.00);
INSERT INTO public.pesanan VALUES (6, 5, 8, '2026-06-26 16:20:00', 47000.00);
INSERT INTO public.pesanan VALUES (7, 2, 7, '2023-06-27 14:22:00', 44000.00);
INSERT INTO public.pesanan VALUES (9, 2, 7, '2026-12-10 15:49:00', 20000.00);


--
-- TOC entry 5126 (class 0 OID 18251)
-- Dependencies: 236
-- Data for Name: supplier; Type: TABLE DATA; Schema: public; Owner: -
--

INSERT INTO public.supplier VALUES (1, 'Supplier Beras Makmur', 'Beras');
INSERT INTO public.supplier VALUES (2, 'Supplier Mie Sejahtera', 'Mie');
INSERT INTO public.supplier VALUES (3, 'Supplier Kopi Nusantara', 'Kopi');
INSERT INTO public.supplier VALUES (4, 'Supplier Telur Segar', 'Telur');
INSERT INTO public.supplier VALUES (5, 'Supplier Susu Mandiri', 'Susu');


--
-- TOC entry 5144 (class 0 OID 0)
-- Dependencies: 233
-- Name: bahan_baku_id_bahan_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.bahan_baku_id_bahan_seq', 5, true);


--
-- TOC entry 5145 (class 0 OID 0)
-- Dependencies: 219
-- Name: cabang_id_cabang_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.cabang_id_cabang_seq', 5, true);


--
-- TOC entry 5146 (class 0 OID 0)
-- Dependencies: 231
-- Name: detail_pesanan_id_detail_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.detail_pesanan_id_detail_seq', 14, true);


--
-- TOC entry 5147 (class 0 OID 0)
-- Dependencies: 221
-- Name: karyawan_id_karyawan_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.karyawan_id_karyawan_seq', 13, true);


--
-- TOC entry 5148 (class 0 OID 0)
-- Dependencies: 225
-- Name: menu_id_menu_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.menu_id_menu_seq', 10, true);


--
-- TOC entry 5149 (class 0 OID 0)
-- Dependencies: 223
-- Name: penempatan_id_penempatan_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.penempatan_id_penempatan_seq', 15, true);


--
-- TOC entry 5150 (class 0 OID 0)
-- Dependencies: 237
-- Name: pengadaan_id_pengadaan_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.pengadaan_id_pengadaan_seq', 5, true);


--
-- TOC entry 5151 (class 0 OID 0)
-- Dependencies: 229
-- Name: pesanan_id_pesanan_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.pesanan_id_pesanan_seq', 9, true);


--
-- TOC entry 5152 (class 0 OID 0)
-- Dependencies: 235
-- Name: supplier_id_supplier_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.supplier_id_supplier_seq', 5, true);


--
-- TOC entry 4945 (class 2606 OID 18249)
-- Name: bahan_baku bahan_baku_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.bahan_baku
    ADD CONSTRAINT bahan_baku_pkey PRIMARY KEY (id_bahan);


--
-- TOC entry 4927 (class 2606 OID 18116)
-- Name: cabang cabang_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.cabang
    ADD CONSTRAINT cabang_pkey PRIMARY KEY (id_cabang);


--
-- TOC entry 4943 (class 2606 OID 18227)
-- Name: detail_pesanan detail_pesanan_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.detail_pesanan
    ADD CONSTRAINT detail_pesanan_pkey PRIMARY KEY (id_detail);


--
-- TOC entry 4931 (class 2606 OID 18127)
-- Name: karyawan karyawan_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.karyawan
    ADD CONSTRAINT karyawan_pkey PRIMARY KEY (id_karyawan);


--
-- TOC entry 4937 (class 2606 OID 18171)
-- Name: makanan makanan_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.makanan
    ADD CONSTRAINT makanan_pkey PRIMARY KEY (id_menu);


--
-- TOC entry 4935 (class 2606 OID 18165)
-- Name: menu menu_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.menu
    ADD CONSTRAINT menu_pkey PRIMARY KEY (id_menu);


--
-- TOC entry 4939 (class 2606 OID 18183)
-- Name: minuman minuman_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.minuman
    ADD CONSTRAINT minuman_pkey PRIMARY KEY (id_menu);


--
-- TOC entry 4933 (class 2606 OID 18144)
-- Name: penempatan penempatan_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.penempatan
    ADD CONSTRAINT penempatan_pkey PRIMARY KEY (id_penempatan);


--
-- TOC entry 4949 (class 2606 OID 18274)
-- Name: pengadaan pengadaan_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.pengadaan
    ADD CONSTRAINT pengadaan_pkey PRIMARY KEY (id_pengadaan);


--
-- TOC entry 4941 (class 2606 OID 18203)
-- Name: pesanan pesanan_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.pesanan
    ADD CONSTRAINT pesanan_pkey PRIMARY KEY (id_pesanan);


--
-- TOC entry 4947 (class 2606 OID 18258)
-- Name: supplier supplier_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.supplier
    ADD CONSTRAINT supplier_pkey PRIMARY KEY (id_supplier);


--
-- TOC entry 4929 (class 2606 OID 18118)
-- Name: cabang uq_cabang_nama; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.cabang
    ADD CONSTRAINT uq_cabang_nama UNIQUE (nama_cabang);


--
-- TOC entry 4957 (class 2606 OID 18233)
-- Name: detail_pesanan fk_detail_menu; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.detail_pesanan
    ADD CONSTRAINT fk_detail_menu FOREIGN KEY (id_menu) REFERENCES public.menu(id_menu);


--
-- TOC entry 4958 (class 2606 OID 18228)
-- Name: detail_pesanan fk_detail_pesanan; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.detail_pesanan
    ADD CONSTRAINT fk_detail_pesanan FOREIGN KEY (id_pesanan) REFERENCES public.pesanan(id_pesanan) ON DELETE CASCADE;


--
-- TOC entry 4950 (class 2606 OID 18128)
-- Name: karyawan fk_karyawan_atasan; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.karyawan
    ADD CONSTRAINT fk_karyawan_atasan FOREIGN KEY (id_atasan) REFERENCES public.karyawan(id_karyawan);


--
-- TOC entry 4953 (class 2606 OID 18172)
-- Name: makanan fk_makanan_menu; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.makanan
    ADD CONSTRAINT fk_makanan_menu FOREIGN KEY (id_menu) REFERENCES public.menu(id_menu) ON DELETE CASCADE;


--
-- TOC entry 4954 (class 2606 OID 18184)
-- Name: minuman fk_minuman_menu; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.minuman
    ADD CONSTRAINT fk_minuman_menu FOREIGN KEY (id_menu) REFERENCES public.menu(id_menu) ON DELETE CASCADE;


--
-- TOC entry 4951 (class 2606 OID 18150)
-- Name: penempatan fk_penempatan_cabang; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.penempatan
    ADD CONSTRAINT fk_penempatan_cabang FOREIGN KEY (id_cabang) REFERENCES public.cabang(id_cabang) ON DELETE RESTRICT;


--
-- TOC entry 4952 (class 2606 OID 18145)
-- Name: penempatan fk_penempatan_karyawan; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.penempatan
    ADD CONSTRAINT fk_penempatan_karyawan FOREIGN KEY (id_karyawan) REFERENCES public.karyawan(id_karyawan) ON DELETE RESTRICT;


--
-- TOC entry 4959 (class 2606 OID 18275)
-- Name: pengadaan fk_pengadaan_bahan; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.pengadaan
    ADD CONSTRAINT fk_pengadaan_bahan FOREIGN KEY (id_bahan) REFERENCES public.bahan_baku(id_bahan);


--
-- TOC entry 4960 (class 2606 OID 18285)
-- Name: pengadaan fk_pengadaan_cabang; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.pengadaan
    ADD CONSTRAINT fk_pengadaan_cabang FOREIGN KEY (id_cabang) REFERENCES public.cabang(id_cabang);


--
-- TOC entry 4961 (class 2606 OID 18280)
-- Name: pengadaan fk_pengadaan_supplier; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.pengadaan
    ADD CONSTRAINT fk_pengadaan_supplier FOREIGN KEY (id_supplier) REFERENCES public.supplier(id_supplier);


--
-- TOC entry 4955 (class 2606 OID 18204)
-- Name: pesanan fk_pesanan_cabang; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.pesanan
    ADD CONSTRAINT fk_pesanan_cabang FOREIGN KEY (id_cabang) REFERENCES public.cabang(id_cabang);


--
-- TOC entry 4956 (class 2606 OID 18209)
-- Name: pesanan fk_pesanan_karyawan; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.pesanan
    ADD CONSTRAINT fk_pesanan_karyawan FOREIGN KEY (id_karyawan) REFERENCES public.karyawan(id_karyawan);


-- Completed on 2026-11-29 23:32:04

--
-- PostgreSQL database dump complete
--

\unrestrict brqCvYGcZpA2mOj5BRhWgSjI4HIUxygQkTIDKXwx5L4nCah0k1ahNNXfrb7WE37

