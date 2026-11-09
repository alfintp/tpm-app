// Harus sinkron dengan Role::DATA_PERMISSIONS di backend.
export const DATA_PERMISSION_GROUPS = [
  {
    key: 'machine',
    label: 'Mesin',
    add: [
      { key: 'machine.create', label: 'Tambah mesin' },
      { key: 'machine.import', label: 'Import mesin' },
      { key: 'machine.edit', label: 'Edit mesin' },
    ],
    delete: [
      { key: 'machine.delete', label: 'Hapus mesin' },
    ],
  },
  {
    key: 'component',
    label: 'Komponen',
    add: [
      { key: 'component.create', label: 'Tambah komponen' },
      { key: 'component.import', label: 'Import komponen & indikator' },
      { key: 'component.edit', label: 'Edit komponen' },
    ],
    delete: [
      { key: 'component.delete', label: 'Hapus komponen' },
    ],
  },
  {
    key: 'stock',
    label: 'Stock',
    add: [
      { key: 'stock.create', label: 'Tambah stok' },
      { key: 'stock.import', label: 'Import stok' },
      { key: 'stock.edit', label: 'Edit stok' },
      { key: 'stock.restock', label: 'Restock' },
      { key: 'stock.bulk_limit', label: 'Atur batas minimum massal' },
    ],
    delete: [
      { key: 'stock.delete', label: 'Hapus stok' },
    ],
  },
  {
    key: 'dashboard',
    label: 'Dashboard',
    add: [],
    delete: [],
    view: [
      { key: 'dashboard.summary', label: 'Lihat rangkuman (kepatuhan, stok, aktivitas, rekap)' },
    ],
  },
];

export const ALL_DATA_PERMISSION_KEYS = DATA_PERMISSION_GROUPS.flatMap(group => [
  ...group.add.map(item => item.key),
  ...group.delete.map(item => item.key),
  ...(group.view ?? []).map(item => item.key),
]);
