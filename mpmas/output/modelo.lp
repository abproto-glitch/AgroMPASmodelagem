\ AgroMPMAS - catalogo (kits e sensores)
Maximize
  obj: 2000 qsell_tomate_F1_T1 - 2000 qbuy_tomate_F1_T1 - 50000 x_tomate_F1_T1_S1 + 1200 qsell_alface_F1_T1 - 1200 qbuy_alface_F1_T1 - 18000 x_alface_F1_T1_S1 - 0.3 w_F1_T1_S1 - 0.5 e_F1_T1 - 350 mkit_gota250_F1_T1 - 650 mkit_gota500_F1_T1 - 10000 mkit_gotaHectare_F1_T1 - 300 iot_umidadeSolo_F1_T1 - 500 iot_umidadeSoloPro_F1_T1 - 0.05 cr_F1_T1
Subject To
  land_F1_T1_S1: 1 x_tomate_F1_T1_S1 + 1 x_alface_F1_T1_S1 <= 1
  water_F1_T1: 1 w_F1_T1_S1 <= 6000
  water_demand_F1_T1_S1: - 1 w_F1_T1_S1 + 5000 x_tomate_F1_T1_S1 + 2500 x_alface_F1_T1_S1 - 1500 a_gota250_F1_T1_S1 - 1500 a_gota500_F1_T1_S1 - 1500 a_gotaHectare_F1_T1_S1 <= 0
  kit_sel_F1_T1: 1 z_gota250_F1_T1 + 1 z_gota500_F1_T1 + 1 z_gotaHectare_F1_T1 <= 1
  kit_units_gota250_F1_T1: 1 mkit_gota250_F1_T1 - 40 z_gota250_F1_T1 <= 0
  kit_units_gota500_F1_T1: 1 mkit_gota500_F1_T1 - 20 z_gota500_F1_T1 <= 0
  kit_units_gotaHectare_F1_T1: 1 mkit_gotaHectare_F1_T1 - 1 z_gotaHectare_F1_T1 <= 0
  kit_cap_gota250_F1_T1: - 0.025 mkit_gota250_F1_T1 + 1 a_gota250_F1_T1_S1 <= 0
  kit_cap_gota500_F1_T1: - 0.05 mkit_gota500_F1_T1 + 1 a_gota500_F1_T1_S1 <= 0
  kit_cap_gotaHectare_F1_T1: - 1 mkit_gotaHectare_F1_T1 + 1 a_gotaHectare_F1_T1_S1 <= 0
  drip_cov_F1_T1_S1: 1 a_gota250_F1_T1_S1 + 1 a_gota500_F1_T1_S1 + 1 a_gotaHectare_F1_T1_S1 - 1 x_tomate_F1_T1_S1 - 1 x_alface_F1_T1_S1 <= 0
  sen_sel_F1_T1: 1 ysen_umidadeSolo_F1_T1 + 1 ysen_umidadeSoloPro_F1_T1 <= 1
  sen_units_umidadeSolo_F1_T1: 1 iot_umidadeSolo_F1_T1 - 2 ysen_umidadeSolo_F1_T1 <= 0
  sen_units_umidadeSoloPro_F1_T1: 1 iot_umidadeSoloPro_F1_T1 - 1 ysen_umidadeSoloPro_F1_T1 <= 0
  sensor_cov_F1_T1: 1 g_tomate_F1_T1_S1 + 1 g_alface_F1_T1_S1 - 0.5 iot_umidadeSolo_F1_T1 - 1 iot_umidadeSoloPro_F1_T1 <= 0
  yield_cap_tomate_F1_T1_S1: 1 Y_tomate_F1_T1_S1 - 80 x_tomate_F1_T1_S1 - 18 g_tomate_F1_T1_S1 <= 0
  yield_cap_alface_F1_T1_S1: 1 Y_alface_F1_T1_S1 - 25 x_alface_F1_T1_S1 - 2.5 g_alface_F1_T1_S1 <= 0
  prec_x_tomate_F1_T1_S1: 1 g_tomate_F1_T1_S1 - 1 x_tomate_F1_T1_S1 <= 0
  prec_a_tomate_F1_T1_S1: 1 g_tomate_F1_T1_S1 - 1 a_gota250_F1_T1_S1 - 1 a_gota500_F1_T1_S1 - 1 a_gotaHectare_F1_T1_S1 <= 0
  prec_x_alface_F1_T1_S1: 1 g_alface_F1_T1_S1 - 1 x_alface_F1_T1_S1 <= 0
  prec_a_alface_F1_T1_S1: 1 g_alface_F1_T1_S1 - 1 a_gota250_F1_T1_S1 - 1 a_gota500_F1_T1_S1 - 1 a_gotaHectare_F1_T1_S1 <= 0
  sales_tomate_F1_T1: 1 qsell_tomate_F1_T1 - 1 Y_tomate_F1_T1_S1 <= 0
  sales_alface_F1_T1: 1 qsell_alface_F1_T1 - 1 Y_alface_F1_T1_S1 <= 0
  balance_tomate_F1_T1: 1 qbuy_tomate_F1_T1 - 1 qsell_tomate_F1_T1 + 1 Y_tomate_F1_T1_S1 >= 0
  balance_alface_F1_T1: 1 qbuy_alface_F1_T1 - 1 qsell_alface_F1_T1 + 1 Y_alface_F1_T1_S1 >= 0
  capital_F1_T1: 50000 x_tomate_F1_T1_S1 + 18000 x_alface_F1_T1_S1 + 350 mkit_gota250_F1_T1 + 650 mkit_gota500_F1_T1 + 10000 mkit_gotaHectare_F1_T1 + 300 iot_umidadeSolo_F1_T1 + 500 iot_umidadeSoloPro_F1_T1 + 1 sav_F1_T1 - 1 cr_F1_T1 <= 20000
  energy_F1_T1: 1 e_F1_T1 - 0.1 w_F1_T1_S1 - 0.05 a_gota250_F1_T1_S1 - 0.05 a_gota500_F1_T1_S1 - 0.05 a_gotaHectare_F1_T1_S1 = 0
Bounds
  0 <= cr_F1_T1 <= 60000
  0 <= sav_F1_T1
  0 <= e_F1_T1
  0 <= mkit_gota250_F1_T1 <= 40
  0 <= a_gota250_F1_T1_S1
  0 <= mkit_gota500_F1_T1 <= 20
  0 <= a_gota500_F1_T1_S1
  0 <= mkit_gotaHectare_F1_T1 <= 1
  0 <= a_gotaHectare_F1_T1_S1
  0 <= iot_umidadeSolo_F1_T1 <= 2
  0 <= iot_umidadeSoloPro_F1_T1 <= 1
  0 <= w_F1_T1_S1
  0 <= qsell_tomate_F1_T1
  0 <= qbuy_tomate_F1_T1
  0 <= x_tomate_F1_T1_S1
  0 <= Y_tomate_F1_T1_S1
  0 <= g_tomate_F1_T1_S1
  0 <= qsell_alface_F1_T1
  0 <= qbuy_alface_F1_T1
  0 <= x_alface_F1_T1_S1
  0 <= Y_alface_F1_T1_S1
  0 <= g_alface_F1_T1_S1
General
  mkit_gota250_F1_T1
  mkit_gota500_F1_T1
  mkit_gotaHectare_F1_T1
  iot_umidadeSolo_F1_T1
  iot_umidadeSoloPro_F1_T1
Binary
  z_gota250_F1_T1
  z_gota500_F1_T1
  z_gotaHectare_F1_T1
  ysen_umidadeSolo_F1_T1
  ysen_umidadeSoloPro_F1_T1
End
