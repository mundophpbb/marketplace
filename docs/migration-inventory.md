# Migration inventory

Existing migration files retained unchanged for upgrades and clean installations. The extension version and internal schema version are independent. No new migration in 2.0.0 or 2.0.1. Version 2.1.0 adds `v_1_4_43` and version 2.1.3 adds `v_1_4_44` (one config value each).

| Migration | Declared dependencies |
| --- | --- |
| `install_data` | `install_schema` |
| `install_schema` | `v320` |
| `install_ucp_module` | `install_data` |
| `v_1_4_1` | `install_data` |
| `v_1_4_2` | `v_1_4_1` |
| `v_1_4_3` | `v_1_4_2` |
| `v_1_4_4` | `v_1_4_3` |
| `v_1_4_5` | `v_1_4_4` |
| `v_1_4_6` | `v_1_4_5` |
| `v_1_4_7` | `v_1_4_6` |
| `v_1_4_8` | `v_1_4_7` |
| `v_1_4_9` | `v_1_4_8` |
| `v_1_4_10` | `v_1_4_9` |
| `v_1_4_11` | `v_1_4_10` |
| `v_1_4_12` | `v_1_4_11` |
| `v_1_4_13` | `v_1_4_12` |
| `v_1_4_14` | `v_1_4_13` |
| `v_1_4_15` | `v_1_4_14, install_ucp_module` |
| `v_1_4_16` | `v_1_4_15` |
| `v_1_4_17` | `v_1_4_16` |
| `v_1_4_18` | `v_1_4_17` |
| `v_1_4_19` | `v_1_4_18, install_ucp_module` |
| `v_1_4_20` | `v_1_4_19` |
| `v_1_4_21` | `v_1_4_20` |
| `v_1_4_22` | `v_1_4_21` |
| `v_1_4_23` | `v_1_4_22` |
| `v_1_4_24` | `v_1_4_23` |
| `v_1_4_25` | `v_1_4_24` |
| `v_1_4_26` | `v_1_4_25` |
| `v_1_4_27` | `v_1_4_26` |
| `v_1_4_28` | `v_1_4_27` |
| `v_1_4_29` | `v_1_4_28` |
| `v_1_4_30` | `v_1_4_29` |
| `v_1_4_31` | `v_1_4_30` |
| `v_1_4_32` | `v_1_4_31` |
| `v_1_4_33` | `v_1_4_32` |
| `v_1_4_34` | `v_1_4_33` |
| `v_1_4_35` | `v_1_4_34` |
| `v_1_4_36` | `v_1_4_35` |
| `v_1_4_37` | `v_1_4_36` |
| `v_1_4_38` | `v_1_4_37` |
| `v_1_4_39` | `v_1_4_38` |
| `v_1_4_40` | `v_1_4_39` |
| `v_1_4_41` | `v_1_4_40` |
| `v_1_4_42` | `v_1_4_41` |
| `v_1_4_43` | `v_1_4_42` |
| `v_1_4_44` | `v_1_4_43` |
