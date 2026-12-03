<?php

namespace App\Enums;

/**
 * Peran (role spatie). Satu user boleh punya beberapa peran.
 * Pemetaan peran → izin di sini adalah satu-satunya sumber kebenaran;
 * RolePermissionSeeder menyalinnya ke database.
 */
enum Peran: string
{
    case Admin = 'admin';
    case Front = 'front';
    case Verifikator = 'verifikator';
    case ScanningCesium = 'scanning_cesium';
    case Input2 = 'input_2';
    case Input3 = 'input_3';
    case Input5 = 'input_5';
    case PetugasCetak = 'petugas_cetak';
    case BendaharaPnbp = 'bendahara_pnbp';
    case PetugasArsip = 'petugas_arsip';
    case Pimpinan = 'pimpinan';
    case PengelolaLhu = 'pengelola_lhu';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Admin',
            self::Front => 'Front / Input 1',
            self::Verifikator => 'Verifikator',
            self::ScanningCesium => 'Scanning Cesium-137',
            self::Input2 => 'Input 2',
            self::Input3 => 'Input 3 / Verifikator Final',
            self::Input5 => 'Input 5 (Blanko)',
            self::PetugasCetak => 'Petugas Cetak',
            self::BendaharaPnbp => 'Bendahara PNBP',
            self::PetugasArsip => 'Petugas Arsip',
            self::Pimpinan => 'Pimpinan (hanya melihat)',
            self::PengelolaLhu => 'Pengelola LHU',
        };
    }

    /** @return list<Izin> */
    public function izin(): array
    {
        return match ($this) {
            self::Admin => Izin::cases(),
            self::Front => [Izin::PermohonanBuat, Izin::TahapPenyerahan, Izin::PengembalianDraftKelola],
            self::Verifikator => [Izin::TahapVerifikasi],
            self::ScanningCesium => [Izin::TahapScanning],
            self::Input2 => [Izin::TahapInput2, Izin::PelabuhanTambah],
            self::Input3 => [Izin::TahapInput3, Izin::PengembalianDraftKelola, Izin::SeriUkKelola],
            self::Input5 => [Izin::TahapInput5],
            self::PetugasCetak => [Izin::TahapCetak],
            self::BendaharaPnbp => [Izin::TahapPnbp],
            self::PetugasArsip => [Izin::TahapArsip],
            self::Pimpinan => [],
            self::PengelolaLhu => [Izin::LhuKelola],
        };
    }

    /** @return array<string, string> untuk dropdown/checkbox: nilai => label */
    public static function opsi(): array
    {
        $opsi = [];
        foreach (self::cases() as $peran) {
            $opsi[$peran->value] = $peran->label();
        }

        return $opsi;
    }
}
