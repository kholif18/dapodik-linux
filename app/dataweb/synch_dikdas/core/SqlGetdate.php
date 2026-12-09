<?PHP 

function sqlGetData($jenis='', $tabel='', $sekolah_id='', $max_begin_sync='', $begin_sync='', $field="a.*", $SQL_COND=''){
		$SQL='';
		if($jenis == 1) // untuk keperluan prefill
		{
			$SQL_COND = $SQL_COND;
		}	
		
		if($jenis == 2) // untuk keperluan sinkronisasi
		{
			$SQL_COND = ' and a.last_update > ' . "'".$max_begin_sync."'" .' and a.last_update <> ' ."'".$begin_sync."'";
		}
			
		if($jenis == 3) // untuk keperluan getdata lokal sync
		{
			$SQL_COND = ' and a.last_update > a.last_sync ';
		}	
		
		if($jenis == 4) // untuk keperluan cek soft delete data
		{
			$SQL_COND = ' and a.soft_delete = 1 ';
		}	
			
	/*# mulai query #*/
		if ($tabel == 'sekolah')
			{
				 $SQL = 	'select '.$field.' 
									from sekolah a  
									where (a.sekolah_id = ' . "'$sekolah_id' ". $SQL_COND	 . ' )';
			} 
		else if($tabel == 'ijazah_pd'
			)
				{
			 $SQL = ' SELECT  '.$field.' 
						FROM ' . $tabel . ' a  
						join registrasi_peserta_didik b  on a.registrasi_id = b.registrasi_id 
						join man_akses.pengguna p on a.updater_id = p.pengguna_id  
						and p.soft_delete = 0 and p.aktif = 1
						where b.soft_delete = 0 
						and b.sekolah_id = ' . "'$sekolah_id'" .' ' .
						$SQL_COND;
			
			}	

		else if($tabel == 'peserta_didik' or
				$tabel == 'kesejahteraan_pd' or
				$tabel == 'sertifikasi_pd' or
				$tabel == 'paspor_pd' OR
				$tabel == 'kitas_pd'
			)
				{
			 $SQL = ' SELECT  '.$field.' 
						FROM ' . $tabel . ' a  
						join registrasi_peserta_didik b  on a.peserta_didik_id = b.peserta_didik_id 
						join man_akses.pengguna p on a.updater_id = p.pengguna_id  
						and p.soft_delete = 0 and p.aktif = 1
						where b.soft_delete = 0 
						and b.sekolah_id = ' . "'$sekolah_id'" .' ' .
						$SQL_COND;
			
			}
		else if ( $tabel == 'akreditasi_sp'
			or $tabel == 'blockgrant'
			or $tabel == 'layanan_kebutuhan_khusus'
			or $tabel == 'ptk_tugas_tambahan' 
			or $tabel == 'sasaran_pengawasan' 
			or $tabel == 'sekolah_longitudinal' 
			or $tabel == 'tabel_selected_temp' 
			or $tabel == 'vld_sekolah' 
			or $tabel == 'sanitasi'
			or $tabel == 'ptk_baru'		
			or $tabel == 'peserta_didik_baru'
			or $tabel == 'tugas_tambahan' 
			or $tabel == 'mou' 
			or $tabel == 'jurusan_sp'
			or $tabel == 'unit_usaha'
			or $tabel == 'layanan_khusus'
			or $tabel == 'kepanitiaan'
			or $tabel == 'ruang'
			or $tabel == 'bangunan'
			or $tabel == 'tanah'
			or $tabel == 'buku'
			or $tabel == 'alat'
			or $tabel == 'angkutan'
			or $tabel == 'izin_operasional'
			or $tabel == 'sekolah_paud'
			or $tabel == 'listrik'
			or $tabel == 'internet'
			)
				{
				 $SQL = 'SELECT  '.$field.' FROM ' . $tabel 
								. ' a  
								join man_akses.pengguna p on a.updater_id = p.pengguna_id 
								and p.soft_delete = 0 and p.aktif = 1
								where a.sekolah_id = ' . "'$sekolah_id'"
								. $SQL_COND;
				}
		else if ( $tabel == 'prasarana_dari_blockgrant'
			or $tabel == 'sarana_dari_blockgrant' 
			or $tabel == 'angkutan_dari_blockgrant'
			or $tabel == 'bangunan_dari_blockgrant'
			or $tabel == 'tanah_dari_blockgrant'
			or $tabel == 'alat_dari_blockgrant'
			)
				{
					$SQL = 'SELECT  '.$field.' FROM ' . $tabel 
								. ' a join blockgrant b on a.blockgrant_id = b.blockgrant_id
								join man_akses.pengguna p on a.updater_id = p.pengguna_id  
								and p.soft_delete = 0 and p.aktif = 1
							where b.sekolah_id = ' . "'$sekolah_id'"
								. $SQL_COND;
				}
		else if($tabel == 'peserta_didik_baru'
		)
				{
				 $SQL = 'SELECT  '.$field.' FROM ' . $tabel . 
				 ' a join ref.semester s on a.tahun_ajaran_id = s.tahun_ajaran_id and s.expired_date is null
				 where peserta_didik_id is null and  sekolah_id = ' . "'$sekolah_id'". $SQL_COND.
				 ' union SELECT  '.$field.' FROM ' . $tabel . 
				 ' a join registrasi_peserta_didik b on a.peserta_didik_id = b.peserta_didik_id 
				 join ref.semester s on a.tahun_ajaran_id = s.tahun_ajaran_id and s.expired_date is null
				 where b.sekolah_id = ' . "'$sekolah_id'". $SQL_COND;
				}
						 
		else if( $tabel == 'rombongan_belajar'
			)
				{
				 $SQL = 'SELECT  '.$field.' FROM ' . $tabel 
								. ' a  join ref.semester b on a.semester_id = b.semester_id
								and b.periode_aktif = 1
								join man_akses.pengguna p on a.updater_id = p.pengguna_id 
								and p.soft_delete = 0 and p.aktif = 1
								where a.sekolah_id = ' . "'$sekolah_id'"
								. $SQL_COND;
				} 	
			
		else if( $tabel == 'instalasi'
			)
				{
				 $SQL = 'SELECT  '.$field.' FROM ' . $tabel 
								. ' a  where sekolah_id = ' . "'$sekolah_id'";
				} 
			
		else if ( $tabel == 'anggota_panitia')
			{
			 $SQL = 'SELECT  '.$field.' FROM ' . $tabel 
							. ' a join kepanitiaan b on a.id_panitia = b.id_panitia
							join man_akses.pengguna p on a.updater_id = p.pengguna_id  
								and p.soft_delete = 0 and p.aktif = 1 
							where b.sekolah_id = ' . "'$sekolah_id'"
							. $SQL_COND;
			}
			
			
		else if ( $tabel == 'jur_sp_long')
				{
				 $SQL = 'SELECT  '.$field.' FROM ' . $tabel 
								. ' a join jurusan_sp b on a.jurusan_sp_id = b.jurusan_sp_id 
								join man_akses.pengguna p on a.updater_id = p.pengguna_id  
								and p.soft_delete = 0 and p.aktif = 1
								where b.sekolah_id = ' . "'$sekolah_id'"
								. $SQL_COND;
				}
			
		else if($tabel == 'vld_dudi')
				{
				$SQL = 'SELECT  '.$field.' FROM ' . $tabel . ' a 
									join mou b on a.dudi_id = b.dudi_id
									and b.sekolah_id = ' . "'$sekolah_id'".
									' join man_akses.pengguna p on a.updater_id = p.pengguna_id  
								and p.soft_delete = 0 and p.aktif = 1 '
								. $SQL_COND;
				}
				
		else if ( $tabel == 'anggota_gugus'
			)
				{
				 $SQL = 'SELECT  '.$field.' FROM ' . $tabel 
								. ' a 
								join man_akses.pengguna p on a.updater_id = p.pengguna_id 
								and p.soft_delete = 0 and p.aktif = 1 
								where exists(select 1 from gugus_sekolah 
											where sekolah_inti_id ='. "'$sekolah_id'".' 
											and gugus_id = a.gugus_id ) 
								and a.sekolah_id ='. "'$sekolah_id'".' 
								'.$SQL_COND;
				}
				
		else if ( $tabel == 'gugus_sekolah'
			)
				{
				 $SQL = 'SELECT  '.$field.' FROM ' . $tabel 
								. ' a
								join man_akses.pengguna p on a.updater_id = p.pengguna_id  
								and p.soft_delete = 0 and p.aktif = 1  
								where (a.sekolah_inti_id = ' . "'$sekolah_id'".')'
								. $SQL_COND;
				}
		else if ( $tabel == 'data_dynamic'
			)
				{
				 $SQL = 'SELECT  '.$field.' FROM ' . $tabel 
								. ' a
								join man_akses.pengguna p on a.updater_id = p.pengguna_id  
								and p.soft_delete = 0 and p.aktif = 1  
								where (a.asal_data = '."'1'".' and a.sekolah_id = ' . "'$sekolah_id'".')'
								. $SQL_COND;
				}		
		else if ($tabel == 'pengguna')
				{
				$SQL = "SELECT   $field   
						FROM man_akses.$tabel a join man_akses.role_pengguna b on a.pengguna_id = b.pengguna_id
						where b.sekolah_id =  '$sekolah_id'  $SQL_COND
						union 
						SELECT   $field   
						FROM man_akses.$tabel a join man_akses.role_pengguna b on a.pengguna_id = b.pengguna_id
						where b.sekolah_id =  '$sekolah_id'  $SQL_COND ";
				}
				
		else if ($tabel == 'role_pengguna')
				{
				$SQL = "SELECT   $field   
						FROM man_akses.$tabel a 
						where a.sekolah_id =  '$sekolah_id'  $SQL_COND ";
				}	

		else if($tabel == 'program_inklusi')
				{
				$SQL = 'SELECT  '.$field.' FROM ' . $tabel. ' a 
								join man_akses.pengguna p on a.updater_id = p.pengguna_id 
								and p.soft_delete = 0 and p.aktif = 1  
								where a.sekolah_id = ' . "'$sekolah_id'"
								. $SQL_COND;
				} 
			
		else if($tabel == 'dudi')
				{
				$SQL = 'SELECT  '.$field.' FROM ' . $tabel . ' a   join mou b 
									on a.dudi_id = b.dudi_id
									and b.sekolah_id = ' . "'$sekolah_id'".'
									 join man_akses.pengguna p on a.updater_id = p.pengguna_id  
								and p.soft_delete = 0 and p.aktif = 1 '
								. $SQL_COND;
				} 
			
		else if( $tabel == 'vld_nilai_rapor')
				{
				$SQL = 'SELECT  '.$field.' 
							FROM ' .$tabel. ' a join nilai.nilai_rapor d on a.nilai_id = d.nilai_id
								  join anggota_rombel c on d.anggota_rombel_id = c.anggota_rombel_id
								  join rombongan_belajar b on c.rombongan_belajar_id = b.rombongan_belajar_id
								and b.sekolah_id = ' . "'$sekolah_id'".'
								 join man_akses.pengguna p on a.updater_id = p.pengguna_id  
									and p.soft_delete = 0 and p.aktif = 1 '
								. $SQL_COND;
				}
			
		else if($tabel == 'vld_un')
				{
				$SQL = 'SELECT  a.* FROM ' .$tabel.' a   join nilai.un c  on c.un_id = a.un_id 
									  join registrasi_peserta_didik b on c.registrasi_id = b.registrasi_id
									and b.sekolah_id = ' . "'$sekolah_id'".' 
									join man_akses.pengguna p on a.updater_id = p.pengguna_id  
								and p.soft_delete = 0 and p.aktif = 1 '
								. $SQL_COND;
				}
			
		else if($tabel == 'ptk_terdaftar')
				{
				 $SQL = 'SELECT  '.$field.' FROM ' . $tabel 
								. ' a  join man_akses.pengguna p on a.updater_id = p.pengguna_id 
									and p.soft_delete = 0 and p.aktif = 1 
									where a.sekolah_id = ' . "'$sekolah_id'"
								. $SQL_COND;
						if($jenis == 1)
							$SQL = $SQL . " and soft_delete = 0 " ;		
				} 

		else if($tabel == 'registrasi_peserta_didik' or
				$tabel == 'jadwal' )
				{
				 $SQL = 'SELECT  '.$field.' FROM ' . $tabel 
								. ' a  
								join man_akses.pengguna p on a.updater_id = p.pengguna_id 
									and p.soft_delete = 0 and p.aktif = 1 
									where  a.sekolah_id = ' . "'$sekolah_id'"
								.  $SQL_COND ;
						if($jenis == 1)
							$SQL = $SQL . " and soft_delete = 0" ;
				} 
		else if($tabel == 'sarana' )
				{
				 $SQL = 'SELECT  '.$field.' FROM ' . $tabel 
								. ' a  join man_akses.pengguna p on a.updater_id = p.pengguna_id 
									and p.soft_delete = 0 and p.aktif = 1 
									where a.sekolah_id = ' . "'$sekolah_id'"
								. $SQL_COND .
							' union 
								SELECT '.$field.'
								FROM sarana_longitudinal b    join
										(select x.*
										from sarana x   
										where x.sekolah_id = ' . "'$sekolah_id'" .' ) a
								on a.sarana_id = b.sarana_id 
								join man_akses.pengguna p on b.updater_id = p.pengguna_id 
									and p.soft_delete = 0 and p.aktif = 1 
									where 1=1 '
							. str_replace('a.','b.',$SQL_COND);
				}
		else if( $tabel == 'prasarana' )
				{
				 $SQL = 'SELECT  '.$field.' FROM ' . $tabel 
								. ' a  join man_akses.pengguna p on a.updater_id = p.pengguna_id 
									and p.soft_delete = 0 and p.aktif = 1 
									where a.sekolah_id = ' . "'$sekolah_id'"
								. $SQL_COND.
							' union 
								SELECT '.$field.' 
								FROM prasarana_longitudinal b    join
										(select a.*
										from prasarana a  
										where  a.sekolah_id = ' . "'$sekolah_id'" . ' ) a
								on a.prasarana_id = b.prasarana_id
								join man_akses.pengguna p on b.updater_id = p.pengguna_id 
									and p.soft_delete = 0 and p.aktif = 1  
								where 1=1 '.
								str_replace('a.','b.',$SQL_COND);
				}

		else if ($tabel == 'buku_alat')
				{
				 $SQL = 'SELECT  '.$field.'
								 FROM ' . $tabel . ' a  
								 join man_akses.pengguna p on a.updater_id = p.pengguna_id 
									and p.soft_delete = 0 and p.aktif = 1 
								 where a.sekolah_id = ' . "'$sekolah_id'"
								. $SQL_COND .
								'union 
									SELECT '.$field.' 
									FROM buku_alat_longitudinal b    join
											(select a.*
											from buku_alat a  
											where a.sekolah_id = ' . "'$sekolah_id'" .$SQL_COND .' ) a
									on b.buku_alat_id = a.buku_alat_id 
									join man_akses.pengguna p on b.updater_id = p.pengguna_id 
									and p.soft_delete = 0 and p.aktif = 1 ';
				} 

		else if ($tabel == 'jurusan_kerjasama'
				)
				{
				 $SQL = 'SELECT  '.$field.' FROM ' . $tabel 
								. ' a    join (select x.jurusan_sp_id, x.sekolah_id
													from jurusan_sp x  
													where x.sekolah_id = ' . "'$sekolah_id'".' ) b
								on a.jurusan_sp_id = b.jurusan_sp_id 
								join man_akses.pengguna p on a.updater_id = p.pengguna_id  
									and p.soft_delete = 0 and p.aktif = 1 '
								. $SQL_COND;
				}
				
		else if ($tabel == 'akreditasi_prodi'
				)
				{
				 $SQL = 'SELECT  '.$field.' FROM ' . $tabel 
								. ' a    join (select x.jurusan_sp_id,x.sekolah_id 
													from jurusan_sp x  
													where x.sekolah_id = ' . "'$sekolah_id'".' ) b
								on a.jurusan_sp_id = b.jurusan_sp_id 
								join man_akses.pengguna p on a.updater_id = p.pengguna_id  
									and p.soft_delete = 0 and p.aktif = 1 '
								. $SQL_COND;
				}

		else if ($tabel == 'vld_jurusan_sp'
				)
				{
				 $SQL = 'SELECT  '.$field.' FROM ' . $tabel 
								. ' a    join (select x.jurusan_sp_id,x.sekolah_id 
													from jurusan_sp x  
													where x.sekolah_id = ' . "'$sekolah_id'".' ) b
								on a.jurusan_sp_id = b.jurusan_sp_id 
								join man_akses.pengguna p on a.updater_id = p.pengguna_id  
									and p.soft_delete = 0 and p.aktif = 1 '
								. $SQL_COND;
				}

		else if ($tabel == 'vld_mou'
				)
				{
				 $SQL = 'SELECT  '.$field.' FROM ' . $tabel 
								. ' a    join (select x.mou_id,x.sekolah_id 
														from mou x  
														where x.sekolah_id = ' . "'$sekolah_id'" . ' ) b
								on a.mou_id = b.mou_id 
								join man_akses.pengguna p on a.updater_id = p.pengguna_id  
									and p.soft_delete = 0 and p.aktif = 1 '
								. $SQL_COND;
				}

		else if ($tabel == 'unit_usaha_kerjasama'
				)
				{
				 $SQL = 'SELECT  '.$field.' FROM ' . $tabel 
								. ' a    join (select x.unit_usaha_id,x.sekolah_id 
														from unit_usaha x  
														where x.sekolah_id = ' . "'$sekolah_id'" .' ) b
								on a.unit_usaha_id = b.unit_usaha_id 
								join man_akses.pengguna p on a.updater_id = p.pengguna_id  
									and p.soft_delete = 0 and p.aktif = 1 '
								. $SQL_COND;
				}
		else if($tabel == 'ptk' or
				$tabel == 'bidang_sdm')
				{
				 $SQL = 'SELECT  '.$field.' FROM ' . $tabel 
						. ' a    join (select distinct x.ptk_id,x.sekolah_id 
											from ptk_terdaftar x  
											where x.sekolah_id = ' . "'$sekolah_id'" .' ) b
							on a.ptk_id = b.ptk_id 
							join man_akses.pengguna p on a.updater_id = p.pengguna_id  
									and p.soft_delete = 0 and p.aktif = 1				
						where 1=1 ' . $SQL_COND 
						;
								
				}

		else if ($tabel == 'anak'
			or $tabel == 'beasiswa_ptk'
			or $tabel == 'buku_ptk'
			or $tabel == 'diklat'
			or $tabel == 'karya_tulis'
			or $tabel == 'kesejahteraan'
			or $tabel == 'nilai_test'
			or $tabel == 'penghargaan'
			or $tabel == 'riwayat_gaji_berkala'
			or $tabel == 'rwy_fungsional'
			or $tabel == 'rwy_kepangkatan'
			or $tabel == 'rwy_pend_formal'
			or $tabel == 'rwy_struktural'
			or $tabel == 'rwy_sertifikasi'
			or $tabel == 'tunjangan'
			or $tabel == 'paspor_ptk' 
			or $tabel == 'kitas_ptk'
			)
			{
			 $SQL = 'SELECT '.$field.' FROM ' . $tabel 
					.' a  join ptk_terdaftar b  on  a.ptk_id = b.ptk_id
					join man_akses.pengguna p on a.updater_id = p.pengguna_id  
									and p.soft_delete = 0 and p.aktif = 1 
					where b.soft_delete = 0
					and b.sekolah_id = ' . "'$sekolah_id'".'
					 ' 
					. $SQL_COND;
			} 
		 
		 else if ($tabel == 'pengawas_terdaftar')
				{
				
				 $SQL = 'SELECT  '.$field.' FROM ' . $tabel 
						. ' a  join ptk_terdaftar b  on  a.ptk_id = b.ptk_id 
						where b.soft_delete = 0 
						and b.sekolah_id = ' . "'$sekolah_id'" .' '
						. $SQL_COND.
						' union
						SELECT  '.$field.' FROM ' . $tabel 
						. ' a  join sasaran_pengawasan b  on  a.pengawas_terdaftar_id = b.pengawas_terdaftar_id
						where b.sekolah_id = ' . "'$sekolah_id'" .str_replace('a.','b.',$SQL_COND) .' ';
				}	
		
		else if ($tabel == 'guru_sasaran_pengawas')
				{
				
				 $SQL = 'SELECT  '.$field.' FROM ' . $tabel . ' a  
						join pengawas_terdaftar b  on  a.pengawas_terdaftar_id = b.pengawas_terdaftar_id 
						join ptk_terdaftar c  on  c.ptk_id = b.ptk_id 
						where c.soft_delete = 0 
						and c.sekolah_id = ' . "'$sekolah_id'" .' '
						. $SQL_COND.
						' union
						SELECT  '.$field.' FROM ' . $tabel . ' a  
						join sasaran_pengawasan b  on  b.pengawas_terdaftar_id = b.pengawas_terdaftar_id
						where b.sekolah_id = ' . "'$sekolah_id'" .str_replace('a.','b.',$SQL_COND) .' ';
				}			

		else if ($tabel == 'inpassing')
				{
				 $SQL = 'SELECT '.$field.' FROM ' . $tabel 
						. ' a  join ptk b  on a.ptk_id = b.ptk_id 
						join ptk_terdaftar c  on b.ptk_id = c.ptk_id
						join man_akses.pengguna p on a.updater_id = p.pengguna_id  
									and p.soft_delete = 0 and p.aktif = 1 
						where c.soft_delete = 0 
						and c.sekolah_id = ' . "'$sekolah_id'" .''
						. $SQL_COND;
				} 
				
				
		else if( $tabel == 'anggota_rombel')
			{
					$SQL = 'SELECT  '.$field.' 
							FROM ' . $tabel 
							. ' a  join rombongan_belajar c  on  a.rombongan_belajar_id = c.rombongan_belajar_id	
							join ref.semester s  on left(c.semester_id,4) = left(s.semester_id,4)
								and s.periode_aktif = 1
								and c.sekolah_id = ' . "'$sekolah_id'" .' 
							join registrasi_peserta_didik b  on a.peserta_didik_id = b.peserta_didik_id 
								and b.sekolah_id = c.sekolah_id
							join man_akses.pengguna p on a.updater_id = p.pengguna_id  
									and p.soft_delete = 0 and p.aktif = 1 
							where b.soft_delete = 0 
								and b.sekolah_id = ' . "'$sekolah_id'" .' 
								and b.jenis_keluar_id is null '
					 . $SQL_COND ;
			
					
			} 
			
					
		else if( $tabel == 'beasiswa_peserta_didik'
			or $tabel == 'peserta_didik_longitudinal'
			or $tabel == 'prestasi'
			)
			{
			 $SQL = ' SELECT  '.$field.' FROM ' . $tabel 
							. ' a  join registrasi_peserta_didik b  on a.peserta_didik_id = b.peserta_didik_id 
							join man_akses.pengguna p on a.updater_id = p.pengguna_id  
									and p.soft_delete = 0 and p.aktif = 1 
								where b.soft_delete = 0 
								and b.sekolah_id = ' . "'$sekolah_id'" .' '
							. $SQL_COND;
					 
			} 
			
			
		else if ($tabel == 'buku_alat_longitudinal')
			{
			 $SQL = 'SELECT '.$field.' 
							FROM ' . $tabel 
							. ' a  join buku_alat b  on a.buku_alat_id = b.buku_alat_id
							join man_akses.pengguna p on a.updater_id = p.pengguna_id  
									and p.soft_delete = 0 and p.aktif = 1 
							where b.sekolah_id = ' . "'$sekolah_id'" .' '
							. $SQL_COND ;
			}
			
		else if ($tabel == 'prasarana_longitudinal' 
			or $tabel == 'vld_prasarana')
			{
			 $SQL = 'SELECT '.$field.' FROM ' . $tabel 
					. ' a  join prasarana b  on a.prasarana_id = b.prasarana_id
					join man_akses.pengguna p on a.updater_id = p.pengguna_id  
									and p.soft_delete = 0 and p.aktif = 1 
					where b.sekolah_id = ' . "'$sekolah_id'" .' '
					 . $SQL_COND;
			}
			
		else if ($tabel == 'lembaga_non_sekolah'
			or $tabel == 'tetangga_kabkota')	
			{
			 $SQL = 'SELECT '.$field.' FROM ' . $tabel 
					. ' a  join sekolah b  on a.kode_wilayah = b.kode_wilayah
					join man_akses.pengguna p on a.updater_id = p.pengguna_id  
									and p.soft_delete = 0 and p.aktif = 1 
						where b.sekolah_id = ' . "'$sekolah_id'" .' '
					 . $SQL_COND;
			}	
		
	
		else if ($tabel == 'pembelajaran')
			{
					$SQL = 'SELECT '.$field.' FROM ' . $tabel 
					. ' a  join rombongan_belajar b  on a.rombongan_belajar_id = b.rombongan_belajar_id
										join ref.semester s  on b.semester_id = s.semester_id
										and s.periode_aktif = 1	
										join man_akses.pengguna p on a.updater_id = p.pengguna_id  
										and p.soft_delete = 0 and p.aktif = 1 								
										where b.soft_delete = 0 
										and b.sekolah_id = ' . "'$sekolah_id'" .' '
					 . $SQL_COND. 
					 " ORDER BY COALESCE(a.induk_pembelajaran_id, '00000000-78d8-492f-beec-c9cea048d7d8') ASC" ;			
			} 
		

		else if ($tabel == 'vld_pembelajaran'
				or $tabel == 'buku_pelajaran')
			{
			 $SQL = 'SELECT '.$field.' FROM ' . $tabel 
					. ' a  join pembelajaran b  on a.pembelajaran_id = b.pembelajaran_id 
						join rombongan_belajar c  on b.rombongan_belajar_id = c.rombongan_belajar_id 
						join man_akses.pengguna p on a.updater_id = p.pengguna_id  
									and p.soft_delete = 0 and p.aktif = 1 
						where c.soft_delete = 0
						and c.sekolah_id = ' . "'$sekolah_id'" .' '
					 . $SQL_COND;
			} 

		else if ($tabel == 'sarana_longitudinal')
			{
			 $SQL = 'SELECT '.$field.' FROM ' . $tabel 
					. ' a  join sarana b  on a.sarana_id = b.sarana_id
					join man_akses.pengguna p on a.updater_id = p.pengguna_id  
									and p.soft_delete = 0 and p.aktif = 1 
						where b.sekolah_id = ' . "'$sekolah_id'" . ' '
					 . $SQL_COND;
			} 
		
		else if ($tabel == 'yayasan')
			{
			 $SQL = 'SELECT '.$field.' 
							FROM ' . $tabel 
							. ' a    join sekolah b  
								on  a.yayasan_id = b.yayasan_id 
								join man_akses.pengguna p on a.updater_id = p.pengguna_id  
									and p.soft_delete = 0 and p.aktif = 1 '.
								$SQL_COND.'
							where b.sekolah_id = ' . "'$sekolah_id'". str_replace('a.','b.',$SQL_COND);
			}

		else if ($tabel == 'vld_yayasan')
			{
			 $SQL = 'SELECT '.$field.' FROM ' . $tabel 
					. ' a  join yayasan b  on a.yayasan_id = b.yayasan_id 
					join sekolah c   on b.yayasan_id = c.yayasan_id
					join man_akses.pengguna p on a.updater_id = p.pengguna_id  
									and p.soft_delete = 0 and p.aktif = 1 
					where c.sekolah_id = ' . "'$sekolah_id'" . ' '
					. $SQL_COND;
			}

	/*# start table without sekolah_id relation #*/		 
		else if (   $tabel == 'demografi' )
			{
			 $SQL = 'SELECT  '.$field.' FROM ' . $tabel. ' a  where 1 = 1 '
						. $SQL_COND;
			}
			
	/*# } of table without sekolah_id relation #*/			
			
			

	/*# start table without soft_delete 
			1. group_matpel
			2. large_object
			3. lembaga_pengangkat ->> masuk ref
			4. log_pengguna
			5. metode_kirim
			6. register_pengiriman
			7. sasaran_survey
			8. tetangga_kabkota
			all vld table
	#*/	

			/*# start table without sekolah_id relation #*/	
		else if ($tabel == 'vld_demografi'
				or $tabel == 'group_matpel'
				or $tabel == 'lembaga_pengangkat')
				{
				 $SQL = 'SELECT  '.$field.' 
						FROM ' . $tabel . ' a  
						where 1 = 1';
					if($jenis <> 4 )
						$SQL = $SQL . $SQL_COND;
				}	
			/*# } of table without sekolah_id relation #*/
						
			/*# start table without sync control 
					1. large_object
					2. log_pengguna
					3. metode_kirim ->> di hapus
					4. register_pengiriman ->> di hapus
					5. sasaran_survey
			#*/			
		else if ($tabel == 'sasaran_survey')
					{
					 $SQL = 'SELECT  '.$field.' 
							FROM ' . $tabel . ' a
							where a.sekolah_id = ' . "'$sekolah_id'";
						if($jenis == 4 )
							$SQL = $SQL . $SQL_COND;
					}

		else if ($tabel == 'large_object')
					{
					 $SQL = 'SELECT  '.$field.' FROM blob.' . $tabel 
							. ' a  join sekolah_longitudinal b   on a.blob_id = b.blob_id 
							join man_akses.pengguna p on a.updater_id = p.pengguna_id  
									and p.soft_delete = 0 and p.aktif = 1 
								where b.sekolah_id = ' . "'$sekolah_id'" .' ';
							if($jenis == 4 )
									$SQL = $SQL . $SQL_COND;
					}	
		else if($tabel == 'matev_rapor')
					{
					$SQL = 'SELECT  distinct '.$field.' 
								FROM nilai.'  .$tabel. ' a , rombongan_belajar b ,anggota_rombel c, man_akses.pengguna p
								where  a.rombongan_belajar_id = b.rombongan_belajar_id
								and a.updater_id = p.pengguna_id  
									and p.soft_delete = 0 and p.aktif = 1
								and b.sekolah_id = ' . "'$sekolah_id'" .
								' and c.rombongan_belajar_id = b.rombongan_belajar_id 
								and b.soft_delete = 0
								and c.soft_delete = 0 '
						 . $SQL_COND.
						 ' union SELECT  distinct '.$field.' 
								FROM nilai.'  .$tabel. ' a , rombongan_belajar b ,anggota_rombel c
								where  a.rombongan_belajar_id = b.rombongan_belajar_id
								and a.updater_id = ' . "'$sekolah_id'" .'
								and b.sekolah_id = ' . "'$sekolah_id'" .
								' and c.rombongan_belajar_id = b.rombongan_belajar_id 
								and b.soft_delete = 0
								and c.soft_delete = 0 '
						 . $SQL_COND;
						 
					}
								
				
		else if($tabel == 'un')
					{
					$SQL = 'SELECT '.$field.' FROM nilai.' .$tabel. ' a, registrasi_peserta_didik b, man_akses.pengguna p 
									where a.registrasi_id = b.registrasi_id
									and a.updater_id = p.pengguna_id  
									and p.soft_delete = 0 and p.aktif = 1
									and b.soft_delete = 0
									and b.sekolah_id = ' . "'$sekolah_id'"
									. $SQL_COND.
							' union SELECT '.$field.' FROM nilai.' .$tabel. ' a, registrasi_peserta_didik b 
									where a.registrasi_id = b.registrasi_id
									and a.updater_id = ' . "'$sekolah_id'" .'
									and b.soft_delete = 0
									and b.sekolah_id = ' . "'$sekolah_id'"
									. $SQL_COND;
					}
				
		else if($tabel == 'nilai_rapor' or
				$tabel == 'nilai_ekskul' or
				$tabel == 'nilai_smt' )
					{
					$SQL = 'SELECT  '.$field.' 
								FROM nilai.'  .$tabel. ' a ,rombongan_belajar b ,anggota_rombel c, man_akses.pengguna p
								where  a.anggota_rombel_id = c.anggota_rombel_id
								and a.updater_id = p.pengguna_id  
									and p.soft_delete = 0 and p.aktif = 1
								and b.sekolah_id = ' . "'$sekolah_id'" .
								' and c.rombongan_belajar_id = b.rombongan_belajar_id 
								and b.soft_delete = 0
								and c.soft_delete = 0 '
						 . $SQL_COND.
						 ' union SELECT  '.$field.' 
								FROM nilai.'  .$tabel. ' a ,rombongan_belajar b ,anggota_rombel c
								where  a.anggota_rombel_id = c.anggota_rombel_id
								and a.updater_id = ' . "'$sekolah_id'" .'
								and b.sekolah_id = ' . "'$sekolah_id'" .
								' and c.rombongan_belajar_id = b.rombongan_belajar_id 
								and b.soft_delete = 0
								and c.soft_delete = 0 '
						 . $SQL_COND;
						 
					}
					
		else if($tabel == 'bantuan_pd')
					{
					$SQL = 'SELECT  '.$field.' 
								FROM '  .$tabel. ' a ,rombongan_belajar b ,anggota_rombel c, man_akses.pengguna p 
								where  a.anggota_rombel_id = c.anggota_rombel_id
								and a.updater_id = p.pengguna_id  
									and p.soft_delete = 0 and p.aktif = 1
								and b.sekolah_id = ' . "'$sekolah_id'" .
								' and c.rombongan_belajar_id = b.rombongan_belajar_id 
								and b.soft_delete = 0
								and c.soft_delete = 0 '
						 . $SQL_COND;
						 
					}	
					
		
							
		else if ($tabel == 'log_pengguna')
						{
						 $SQL = 'SELECT '.$field.' FROM ' . $tabel 
								. ' a  join man_akses.pengguna b  on a.pengguna_id = b.pengguna_id and 1=2
									where b.sekolah_id = ' . "'$sekolah_id'".' ' ;
								if($jenis == 4 )
									$SQL = $SQL . $SQL_COND;
						}
				
			/*# } of table without sync control #*/	
					
		else if($tabel == 'akt_pd')
				{
				$SQL = 'SELECT  '.$field.' FROM ' . $tabel . ' a join mou b 
									on a.mou_id = b.mou_id
									and b.sekolah_id = ' . "'$sekolah_id'" .'
									join man_akses.pengguna p  on a.updater_id = p.pengguna_id  
									and p.soft_delete = 0 and p.aktif = 1 '
								. $SQL_COND;
				}

		else if($tabel == 'vld_akt_pd'
			or $tabel == 'anggota_akt_pd'
			or $tabel == 'bimbing_pd'){
				$SQL = 'SELECT  '.$field.' FROM ' . $tabel . ' a 
								join akt_pd b on a.id_akt_pd = b.id_akt_pd
								join mou c on c.mou_id = b.mou_id
									and c.sekolah_id = ' . "'$sekolah_id'".'
								join man_akses.pengguna p  on a.updater_id = p.pengguna_id  
									and p.soft_delete = 0 and p.aktif = 1 '
								. $SQL_COND;
			}		
				
		else if ($tabel == 'vld_tugas_tambahan')
				{
				 $SQL = 'SELECT  '.$field.' FROM ' . $tabel 
						. ' a  join tugas_tambahan b  on a.ptk_tugas_tambahan_id = b.ptk_tugas_tambahan_id
							join man_akses.pengguna p  on a.updater_id = p.pengguna_id  
									and p.soft_delete = 0 and p.aktif = 1
							where b.sekolah_id = ' . "'$sekolah_id'" .' ';
						if($jenis <> 4 )
							$SQL = $SQL . $SQL_COND;
				} 
		
		else if ($tabel == 'vld_rombel'
			or $tabel == 'kelas_ekskul')
				{
				 $SQL = 'SELECT '.$field.' FROM ' . $tabel 
						. ' a  join rombongan_belajar b  on a.rombongan_belajar_id = b.rombongan_belajar_id
							join man_akses.pengguna p  on a.updater_id = p.pengguna_id  
									and p.soft_delete = 0 and p.aktif = 1
							where b.sekolah_id = ' . "'$sekolah_id'" .' ';
						if($jenis <> 4 )
							$SQL = $SQL . $SQL_COND;
				} 
			
		else if ($tabel == 'vld_pd_long')
				{
				 $SQL = ' SELECT '.$field.' FROM ' . $tabel 
							. ' a  join registrasi_peserta_didik b  on a.peserta_didik_id = b.peserta_didik_id
							join man_akses.pengguna p  on a.updater_id = p.pengguna_id  
									and p.soft_delete = 0 and p.aktif = 1
								where b.soft_delete = 0 
								and b.sekolah_id = ' . "'$sekolah_id'" .' ';
						if($jenis <> 4 ){
							$SQL = $SQL . $SQL_COND;
						}
				} 	
		else if ($tabel == 'vld_inpassing')
				{
				 $SQL = 'SELECT '.$field.' FROM ' . $tabel 
						. ' a  join inpassing b  on a.inpassing_id = b.inpassing_id 
						  join ptk c  on b.ptk_id = c.ptk_id 
						  join ptk_terdaftar d  on c.ptk_id = d.ptk_id 
						  join man_akses.pengguna p  on a.updater_id = p.pengguna_id 
									and p.soft_delete = 0 and p.aktif = 1
						  where d.soft_delete = 0 
						  and d.sekolah_id = ' . "'$sekolah_id'" . ' ';
						if($jenis <> 4 )
							$SQL = $SQL . $SQL_COND;
				} 
		
		else if ($tabel == 'vld_tunjangan')
				{
				 $SQL = 'SELECT '.$field.' FROM ' . $tabel 
						. ' a  join  tunjangan b  on a.tunjangan_id = b.tunjangan_id 
							join ptk_terdaftar c  on b.ptk_id = c.ptk_id
							join man_akses.pengguna p  on a.updater_id = p.pengguna_id  
									and p.soft_delete = 0 and p.aktif = 1
							where c.soft_delete = 0 
							and c.sekolah_id = ' . "'$sekolah_id'" . ' ';
						 if($jenis <> 4 )
							$SQL = $SQL . $SQL_COND;
				}
		
		else if ($tabel == 'vld_rwy_struktural')
				{
				 $SQL = 'SELECT  '.$field.' FROM ' . $tabel 
						. ' a  join rwy_struktural b  on a.riwayat_struktural_id = b.riwayat_struktural_id 
							join ptk_terdaftar c  on b.ptk_id = c.ptk_id 
							join man_akses.pengguna p  on a.updater_id = p.pengguna_id  
									and p.soft_delete = 0 and p.aktif = 1
							where c.soft_delete = 0
							and c.sekolah_id = ' . "'$sekolah_id'" . ' ';
						 if($jenis <> 4 )
							$SQL = $SQL . $SQL_COND;
				}		
				
		else if ($tabel == 'vld_rwy_sertifikasi')
				{
				 $SQL = 'SELECT  '.$field.' FROM ' . $tabel 
						. ' a  join rwy_sertifikasi b  on a.riwayat_sertifikasi_id = b.riwayat_sertifikasi_id 
							join ptk_terdaftar c  on b.ptk_id = c.ptk_id
							join man_akses.pengguna p  on a.updater_id = p.pengguna_id  
									and p.soft_delete = 0 and p.aktif = 1
							where c.soft_delete = 0 
							and c.sekolah_id = ' . "'$sekolah_id'" . '';
						 if($jenis <> 4 )
							$SQL = $SQL . $SQL_COND;
				}		
		
		else if ($tabel == 'vld_rwy_pend_formal')
				{
				 $SQL = 'SELECT  '.$field.' FROM ' . $tabel 
						. ' a  join rwy_pend_formal b  on a.riwayat_pendidikan_formal_id = b.riwayat_pendidikan_formal_id 
						join ptk_terdaftar c  on b.ptk_id = c.ptk_id 
						join man_akses.pengguna p  on a.updater_id = p.pengguna_id  
									and p.soft_delete = 0 and p.aktif = 1
						where c.soft_delete = 0 
						and c.sekolah_id = ' . "'$sekolah_id'" . ' ';
						 if($jenis <> 4 )
							$SQL = $SQL . $SQL_COND;
				}		
		
		else if ($tabel == 'vld_rwy_kepangkatan')
				{
				 $SQL = 'SELECT '.$field.' FROM ' . $tabel 
						. ' a  join rwy_kepangkatan b  on a.riwayat_kepangkatan_id = b.riwayat_kepangkatan_id 
							join ptk_terdaftar c  on b.ptk_id = c.ptk_id
							join man_akses.pengguna p  on a.updater_id = p.pengguna_id  
									and p.soft_delete = 0 and p.aktif = 1
							where c.soft_delete = 0 
							and c.sekolah_id = ' . "'$sekolah_id'" . ' ';
						 if($jenis <> 4 )
							$SQL = $SQL . $SQL_COND;
				}		
				
		else if ($tabel == 'vld_rwy_fungsional')
				{
				 $SQL = 'SELECT '.$field.' FROM ' . $tabel 
						. ' a  join rwy_fungsional b  on a.riwayat_fungsional_id = b.riwayat_fungsional_id 
							join ptk_terdaftar c  on b.ptk_id = c.ptk_id
							join man_akses.pengguna p  on a.updater_id = p.pengguna_id  
									and p.soft_delete = 0 and p.aktif = 1
							where c.soft_delete = 0 
							and c.sekolah_id = ' . "'$sekolah_id'" . ' ';
						 if($jenis <> 4 )
							$SQL = $SQL . $SQL_COND;
				}		
		
		else if ($tabel == 'vld_penghargaan')
				{
				 $SQL = 'SELECT '.$field.' FROM ' . $tabel 
						. ' a  join penghargaan b  on a.penghargaan_id = b.penghargaan_id 
							join ptk_terdaftar c  on b.ptk_id = c.ptk_id
							join man_akses.pengguna p  on a.updater_id = p.pengguna_id  
									and p.soft_delete = 0 and p.aktif = 1
							where c.soft_delete = 0
							and c.sekolah_id = ' . "'$sekolah_id'" . ' ';
						 if($jenis <> 4 )
							$SQL = $SQL . $SQL_COND;
				}		
				
		else if ($tabel == 'vld_nilai_test')
				{
				 $SQL = 'SELECT '.$field.' FROM ' . $tabel 
						. ' a  join nilai_test b  on a.nilai_test_id = b.nilai_test_id 
							join ptk_terdaftar c  on b.ptk_id = c.ptk_id
							join man_akses.pengguna p  on a.updater_id = p.pengguna_id  
									and p.soft_delete = 0 and p.aktif = 1
							where c.soft_delete = 0 
							and c.sekolah_id = ' . "'$sekolah_id'" . ' ';
						 if($jenis <> 4 )
							$SQL = $SQL . $SQL_COND;
				}
				
		else if ($tabel == 'vld_kesejahteraan')
				{
				 $SQL = 'SELECT '.$field.' FROM ' . $tabel 
						. ' a  join kesejahteraan b  on a.kesejahteraan_id = b.kesejahteraan_id 
							join ptk_terdaftar c  on b.ptk_id = c.ptk_id 
							join man_akses.pengguna p  on a.updater_id = p.pengguna_id  
									and p.soft_delete = 0 and p.aktif = 1
							where c.soft_delete = 0
							and c.sekolah_id = ' . "'$sekolah_id'" . ' ';
						 if($jenis <> 4 )
							$SQL = $SQL . $SQL_COND;
				}
				 
		else if ($tabel == 'vld_karya_tulis')
				{
				 $SQL = 'SELECT '.$field.' FROM ' . $tabel 
						. ' a  join karya_tulis b  on a.karya_tulis_id = b.karya_tulis_id 
							join ptk_terdaftar c  on b.ptk_id = c.ptk_id
							join man_akses.pengguna p  on a.updater_id = p.pengguna_id  
									and p.soft_delete = 0 and p.aktif = 1
							where c.soft_delete = 0 
							and c.sekolah_id = ' . "'$sekolah_id'" . ' ';
						 if($jenis <> 4 )
							$SQL = $SQL . $SQL_COND;
				}		
		
		else if ($tabel == 'vld_buku_ptk')
				{
				 $SQL = 'SELECT '.$field.' FROM ' . $tabel 
						. ' a  join buku_ptk b  on a.buku_id = b.buku_id
							join ptk_terdaftar c  on b.ptk_id = c.ptk_id
							join man_akses.pengguna p  on a.updater_id = p.pengguna_id  
									and p.soft_delete = 0 and p.aktif = 1
							where c.soft_delete = 0
							and c.sekolah_id = ' . "'$sekolah_id'" . ' ';
						 if($jenis <> 4 )
							$SQL = $SQL . $SQL_COND;
				}		
		
		else if ($tabel == 'vld_bea_ptk')
				{
				 $SQL = 'SELECT '.$field.' FROM ' . $tabel 
						. ' a  join beasiswa_ptk b  on a.beasiswa_ptk_id = b.beasiswa_ptk_id
							join ptk_terdaftar c  on b.ptk_id = c.ptk_id
							join man_akses.pengguna p  on a.updater_id = p.pengguna_id  
									and p.soft_delete = 0 and p.aktif = 1
							where c.soft_delete = 0 
							and c.sekolah_id = ' . "'$sekolah_id'" . ' ';
						 if($jenis <> 4 )
							$SQL = $SQL . $SQL_COND;
				} 		
				
		else if ($tabel == 'vld_anak')
				{
				 $SQL = 'SELECT '.$field.' FROM ' . $tabel 
						. ' a  join anak b  on a.anak_id = b.anak_id 
							join ptk_terdaftar c   on b.ptk_id = c.ptk_id
							join man_akses.pengguna p  on a.updater_id = p.pengguna_id  
									and p.soft_delete = 0 and p.aktif = 1
							where c.soft_delete = 0 
							and c.sekolah_id = ' . "'$sekolah_id'" . ' ' ;
						 if($jenis <> 4 )
							$SQL = $SQL . $SQL_COND;
				} 
							
		else if ($tabel == 'vld_prestasi')
			{
			 $SQL = '  SELECT '.$field.' FROM ' . $tabel 
								. ' a  join prestasi b  on a.prestasi_id = b.prestasi_id 
									join registrasi_peserta_didik c  on b.peserta_didik_id = c.peserta_didik_id 
									join man_akses.pengguna p  on a.updater_id = p.pengguna_id  
									and p.soft_delete = 0 and p.aktif = 1
									where c.soft_delete = 0 
									and c.sekolah_id = ' . "'$sekolah_id'" . ' ';
					 if($jenis <> 4 )
							$SQL = $SQL . $SQL_COND;
			}	
			
		else if ($tabel == 'vld_bea_pd')
			{
			 $SQL = ' SELECT  '.$field.' FROM ' . $tabel 
						. ' a   join beasiswa_peserta_didik b  on a.beasiswa_peserta_didik_id = b.beasiswa_peserta_didik_id 
							join registrasi_peserta_didik c  on b.peserta_didik_id = c.peserta_didik_id 
							join man_akses.pengguna p  on a.updater_id = p.pengguna_id  
									and p.soft_delete = 0 and p.aktif = 1
							where c.soft_delete = 0 
							and c.sekolah_id = ' . "'$sekolah_id'" . ' ' ;
					 if($jenis <> 4 )
							$SQL = $SQL . $SQL_COND	;
			}	
			
		else if ($tabel == 'vld_nonsekolah')
			{
			 $SQL = 'SELECT  '.$field.' FROM ' . $tabel 
					. ' a  join lembaga_non_sekolah b   on a.lembaga_id = b.lembaga_id 
						join sekolah c  on  c.kode_wilayah = b.kode_wilayah
						join man_akses.pengguna p  on a.updater_id = p.pengguna_id  
									and p.soft_delete = 0 and p.aktif = 1
						where c.sekolah_id = ' . "'$sekolah_id'". ' ' ;
					 if($jenis <> 4 )
							$SQL = $SQL . $SQL_COND;
			}		
		
		else if( $tabel == 'vld_peserta_didik')
			{
			 $SQL = ' SELECT  '.$field.' FROM ' . $tabel 
						. ' a  join registrasi_peserta_didik b  on a.peserta_didik_id = b.peserta_didik_id
						join man_akses.pengguna p  on a.updater_id = p.pengguna_id  
									and p.soft_delete = 0 and p.aktif = 1
						where b.soft_delete = 0 
						and b.sekolah_id = ' . "'$sekolah_id'" . ' ';
					 if($jenis <> 4 )
							$SQL = $SQL . $SQL_COND;
			} 	
			
		else if ( $tabel == 'vld_ptk'	)
				{
				
				 $SQL = 'SELECT  '.$field.' FROM ' . $tabel 
						. ' a  join ptk_terdaftar b  on a.ptk_id = b.ptk_id
						join man_akses.pengguna p  on a.updater_id = p.pengguna_id  
									and p.soft_delete = 0 and p.aktif = 1
						where b.soft_delete = 0 
						and b.sekolah_id = ' . "'$sekolah_id'" .' ';
						if($jenis <> 4 )
							$SQL = $SQL . $SQL_COND;
				} 
		
		else if ( $tabel == 'vld_sarana')
			{
			 $SQL = 'SELECT  '.$field.' FROM ' . $tabel 
					. ' a  join sarana b  on a.sarana_id = b.sarana_id
					join man_akses.pengguna p  on a.updater_id = p.pengguna_id  
									and p.soft_delete = 0 and p.aktif = 1
						where b.sekolah_id = ' . "'$sekolah_id'" . ' ';
					 if($jenis <> 4 )
							$SQL = $SQL . $SQL_COND;
			} 
		
				
		else if ( $tabel == 'rwy_kerja'	)
				{
				
				 $SQL = 'SELECT  '.$field.' FROM ' . $tabel 
						. ' a  join ptk_terdaftar b  on a.ptk_id = b.ptk_id 
						join man_akses.pengguna p  on a.updater_id = p.pengguna_id  
									and p.soft_delete = 0 and p.aktif = 1
						where b.soft_delete = 0 
						and b.sekolah_id = ' . "'$sekolah_id'" .' ';
						if($jenis <> 4 )
							$SQL = $SQL . $SQL_COND;
				}

		else if ( $tabel == 'vld_rwy_kerja'	)
				{
				
				 $SQL = 'SELECT  '.$field.' FROM ' . $tabel 
						. ' a  join rwy_kerja b  
						on a.rwy_kerja_id=b.rwy_kerja_id
						join ptk_terdaftar c  
						on b.ptk_id = c.ptk_id 
						join man_akses.pengguna p  on a.updater_id = p.pengguna_id  
									and p.soft_delete = 0 and p.aktif = 1
						where c.soft_delete = 0 
						and c.sekolah_id = ' . "'$sekolah_id'" .' ';
						if($jenis <> 4 )
							$SQL = $SQL . $SQL_COND;
				}
				
		else if($tabel == 'vld_ptk_terdaftar')
				{
				 $SQL = 'SELECT  '.$field.' FROM ' . $tabel 
								. ' a  join ptk_terdaftar b  
								on a.ptk_terdaftar_id = b.ptk_terdaftar_id  
								join man_akses.pengguna p  on a.updater_id = p.pengguna_id  
									and p.soft_delete = 0 and p.aktif = 1
								where b.soft_delete = 0
								and b.sekolah_id = ' . "'$sekolah_id'"
								. $SQL_COND;
				} 
				
		else if($tabel == 'vld_reg_pd' )
				{
				 $SQL = 'SELECT  '.$field.' FROM ' . $tabel 
								. ' a  join registrasi_peserta_didik b    
								on a.registrasi_id=b.registrasi_id 
								join man_akses.pengguna p  on a.updater_id = p.pengguna_id 
									and p.soft_delete = 0 and p.aktif = 1
								where b.soft_delete = 0 
								and b.sekolah_id = ' . "'$sekolah_id'"
								.  $SQL_COND;
				} 		
		
		else if($tabel == 'tracer_lulusan' )
				{
				 $SQL = 'SELECT  '.$field.' FROM ' . $tabel 
								. ' a   join registrasi_peserta_didik b   
								on a.registrasi_id = b.registrasi_id 
								join man_akses.pengguna p  on a.updater_id = p.pengguna_id  
									and p.soft_delete = 0 and p.aktif = 1
								where b.soft_delete = 0 
								and b.sekolah_id = ' . "'$sekolah_id'"
								.  $SQL_COND;
				}
		
		/*#tambahan strutur 298 */
		if ($tabel == 'ruang_longitudinal')
		{
		 $SQL = 'SELECT '.$field.' FROM ' . $tabel 
				. ' a join ruang b on a.id_ruang = b.id_ruang
				join man_akses.pengguna p  on a.updater_id = p.pengguna_id  
									and p.soft_delete = 0 and p.aktif = 1
				join ref.semester s on s.semester_id = a.semester_id
				and s.expired_date is null
				where b.sekolah_id = ' . "'$sekolah_id'" .' '
				 . $SQL_COND;
		}
		
	if ($tabel == 'bangunan_longitudinal')
		{
		 $SQL = 'SELECT '.$field.' FROM ' . $tabel 
				. ' a join bangunan b on a.id_bangunan = b.id_bangunan
				join man_akses.pengguna p  on a.updater_id = p.pengguna_id  
									and p.soft_delete = 0 and p.aktif = 1
				join ref.semester s on s.semester_id = a.semester_id
				and s.expired_date is null
				where b.sekolah_id = ' . "'$sekolah_id'" .' '
				 . $SQL_COND;
		}	
	
	if ($tabel == 'tanah_longitudinal')
		{
		 $SQL = 'SELECT '.$field.' FROM ' . $tabel 
				. ' a join tanah b on a.id_tanah = b.id_tanah
				join man_akses.pengguna p  on a.updater_id = p.pengguna_id  
									and p.soft_delete = 0 and p.aktif = 1
				join ref.semester s on s.tahun_ajaran_id = a.tahun_ajaran_id
				and s.expired_date is null
				where b.sekolah_id = ' . "'$sekolah_id'" .' '
				 . $SQL_COND;
		}
		
	if ($tabel == 'buku_longitudinal')
		{
		 $SQL = 'SELECT '.$field.' FROM ' . $tabel 
				. ' a join buku b on a.id_buku = b.id_buku
				join man_akses.pengguna p  on a.updater_id = p.pengguna_id  
									and p.soft_delete = 0 and p.aktif = 1
				join ref.semester s on s.semester_id = a.semester_id
				and s.expired_date is null
				where b.sekolah_id = ' . "'$sekolah_id'" .' '
				 . $SQL_COND;
		}
	
	if ($tabel == 'alat_longitudinal')
		{
		 $SQL = 'SELECT '.$field.' FROM ' . $tabel 
				. ' a join alat b on a.id_alat = b.id_alat
				join man_akses.pengguna p  on a.updater_id = p.pengguna_id  
									and p.soft_delete = 0 and p.aktif = 1
				join ref.semester s on s.semester_id = a.semester_id
				and s.expired_date is null
				where b.sekolah_id = ' . "'$sekolah_id'" .' '
				 . $SQL_COND;
		}	
	
	if ( $tabel == 'vld_alat')
		{
		 $SQL = 'SELECT  '.$field.' FROM ' . $tabel 
				. ' a join alat b on a.id_alat = b.id_alat
				join man_akses.pengguna p  on a.updater_id = p.pengguna_id  
									and p.soft_delete = 0 and p.aktif = 1
					where b.sekolah_id = ' . "'$sekolah_id'" . ' ';
				 if($jenis <> 4 )
						$SQL = $SQL . $SQL_COND;
		} 
		
	if ( $tabel == 'vld_angkutan')
		{
		 $SQL = 'SELECT  '.$field.' FROM ' . $tabel 
				. ' a join angkutan b on a.id_angkutan = b.id_angkutan
				join man_akses.pengguna p  on a.updater_id = p.pengguna_id  
									and p.soft_delete = 0 and p.aktif = 1
					where b.sekolah_id = ' . "'$sekolah_id'" . ' ';
				 if($jenis <> 4 )
						$SQL = $SQL . $SQL_COND;
		} 
	if ( $tabel == 'vld_bangunan')
		{
		 $SQL = 'SELECT  '.$field.' FROM ' . $tabel 
				. ' a join bangunan b on a.id_bangunan = b.id_bangunan
				join man_akses.pengguna p  on a.updater_id = p.pengguna_id  
									and p.soft_delete = 0 and p.aktif = 1
					where b.sekolah_id = ' . "'$sekolah_id'" . ' ';
				 if($jenis <> 4 )
						$SQL = $SQL . $SQL_COND;
		} 
	if ( $tabel == 'vld_tanah')
		{
		 $SQL = 'SELECT  '.$field.' FROM ' . $tabel 
				. ' a join tanah b on a.id_tanah = b.id_tanah
				join man_akses.pengguna p  on a.updater_id = p.pengguna_id  
									and p.soft_delete = 0 and p.aktif = 1
					where b.sekolah_id = ' . "'$sekolah_id'" . ' ';
				 if($jenis <> 4 )
						$SQL = $SQL . $SQL_COND;
		} 
	/*# } of table without soft delete #*/	
				
	return $SQL;
	}
    
?>