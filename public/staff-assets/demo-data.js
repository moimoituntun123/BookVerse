export const today = () => new Date().toLocaleDateString('vi-VN',{day:'2-digit',month:'2-digit',year:'numeric'});

export const books = [
  {id:'S001',title:'Nhà giả kim',author:'Paulo Coelho',publisher:'NXB Hội Nhà Văn',category:'Văn học'},
  {id:'S002',title:'Cây cam ngọt của tôi',author:'José Mauro de Vasconcelos',publisher:'NXB Hội Nhà Văn',category:'Văn học'},
  {id:'S003',title:'Thói quen nguyên tử',author:'James Clear',publisher:'NXB Thế Giới',category:'Kỹ năng'},
  {id:'S004',title:'Thám tử lừng danh Conan',author:'Gosho Aoyama',publisher:'NXB Kim Đồng',category:'Truyện tranh'},
  {id:'S005',title:'Đắc nhân tâm',author:'Dale Carnegie',publisher:'NXB Tổng Hợp',category:'Kỹ năng'}
];
// ISBN ở đây chỉ dùng để minh họa giao diện, không phải dữ liệu xuất bản đã xác minh.
export const variants = [
  {id:'BT001',bookId:'S001',sku:'BV-NGK-M-2024',isbn:'9786040000019',cover:'Bìa mềm',volume:1,year:2024,price:89000,stock:52,reserved:7,min:12},
  {id:'BT002',bookId:'S001',sku:'BV-NGK-C-2024',isbn:'9786040000026',cover:'Bìa cứng',volume:1,year:2024,price:148000,stock:8,reserved:3,min:10},
  {id:'BT003',bookId:'S002',sku:'BV-CCN-M-2023',isbn:'9786040000033',cover:'Bìa mềm',volume:1,year:2023,price:105000,stock:31,reserved:5,min:10},
  {id:'BT004',bookId:'S003',sku:'BV-TQNT-M-2025',isbn:'9786040000040',cover:'Bìa mềm',volume:1,year:2025,price:169000,stock:6,reserved:2,min:10},
  {id:'BT005',bookId:'S004',sku:'BV-CONAN-T03-M',isbn:'9786040000057',cover:'Bìa mềm',volume:3,year:2024,price:25000,stock:22,reserved:3,min:10},
  {id:'BT006',bookId:'S004',sku:'BV-CONAN-T04-M',isbn:'9786040000064',cover:'Bìa mềm',volume:4,year:2024,price:25000,stock:5,reserved:1,min:10},
  {id:'BT007',bookId:'S005',sku:'BV-DNT-M-2024',isbn:'9786040000071',cover:'Bìa mềm',volume:1,year:2024,price:92000,stock:27,reserved:4,min:10}
];
export const orders = [
  {id:'DH-1045',customer:'Khách hàng 01',phone:'09xx xxx 101',address:'Cầu Giấy, Hà Nội',items:[{id:'BT001',qty:2}],payment:'COD',total:178000,status:'pending',request:null,created:'08:45 · '+today()},
  {id:'DH-1044',customer:'Khách hàng 02',phone:'09xx xxx 102',address:'Thanh Xuân, Hà Nội',items:[{id:'BT003',qty:1},{id:'BT005',qty:2}],payment:'VNPAY',total:155000,status:'pending',request:null,created:'08:25 · '+today()},
  {id:'DH-1043',customer:'Khách hàng 03',phone:'09xx xxx 103',address:'Hai Bà Trưng, Hà Nội',items:[{id:'BT004',qty:1}],payment:'MoMo',total:169000,status:'confirmed',request:null,created:'Hôm qua'},
  {id:'DH-1042',customer:'Khách hàng 04',phone:'09xx xxx 104',address:'Nam Từ Liêm, Hà Nội',items:[{id:'BT006',qty:1}],payment:'COD',total:25000,status:'packed',request:null,created:'Hôm qua'},
  {id:'DH-1041',customer:'Khách hàng 05',phone:'09xx xxx 105',address:'Hà Đông, Hà Nội',items:[{id:'BT002',qty:1}],payment:'VNPAY',total:148000,status:'shipping',request:null,created:'30/10/2026'},
  {id:'DH-1040',customer:'Khách hàng 06',phone:'09xx xxx 106',address:'Long Biên, Hà Nội',items:[{id:'BT007',qty:1}],payment:'COD',total:92000,status:'pending',request:'cancel',created:'Hôm qua',reason:'Đặt nhầm sản phẩm'},
  {id:'DH-1039',customer:'Khách hàng 07',phone:'09xx xxx 107',address:'Hoàng Mai, Hà Nội',items:[{id:'BT005',qty:1}],payment:'VNPAY',total:25000,status:'completed',request:'return',created:'29/10/2026',reason:'Sản phẩm bị lỗi in'},
  {id:'DH-1038',customer:'Khách hàng 08',phone:'09xx xxx 108',address:'Đống Đa, Hà Nội',items:[{id:'BT001',qty:1}],payment:'COD',total:89000,status:'completed',request:null,created:'28/10/2026'}
];
export const slips = [{id:'PG-0038',orderId:'DH-1041',carrier:'Giao hàng nhanh',tracking:'GHN-DEMO-0038',date:'30/10/2026'}];
export const movements = [{id:'NK-020',variantId:'BT001',type:'in',qty:25,note:'Nhập bổ sung theo kế hoạch',date:'31/10/2026'},{id:'XK-019',variantId:'BT004',type:'out',qty:2,note:'Xuất điều chỉnh nội bộ',date:'30/10/2026'}];
export const activities = [
  {text:'Đơn <b>DH-1043</b> đã được xác nhận.',date:'09:10 · Hôm nay',icon:'check-circle'},
  {text:'Kho vừa nhập <b>25 cuốn Nhà giả kim</b>.',date:'16:30 · Hôm qua',icon:'down'},
  {text:'Có yêu cầu hoàn hàng của <b>DH-1039</b>.',date:'15:12 · Hôm qua',icon:'return'}
];
