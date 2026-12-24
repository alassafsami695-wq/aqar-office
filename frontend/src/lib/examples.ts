import type { PropertyCardData } from "./types";

export const examples:PropertyCardData[] = ["فيلا بحديقة خاصة في يعفور","شقة مفروشة في المالكي","منزل عائلي في دمر"].map((title,i)=>{
  const photo="/designs/"+["luxury","modern","classic"][i]+".jpg";
  return {
    id:i+1,code:"D-10"+i,slug:"example-"+i,title,listing_type:i===1?"rent":"sale",
    listing_type_label:i===1?"للإيجار":"للبيع",status:"available",status_label:"متاح",is_sold:false,
    property_type:null,governorate:{id:1,name_ar:"دمشق",slug:"damascus"},area:null,address:null,
    latitude:null,longitude:null,price:[390000,650,157000][i],price_formatted:["390,000 $","650 $","157,000 $"][i],
    price_hidden:false,price_note:null,currency:"USD",currency_label:"دولار",currency_symbol:"$",
    price_period:i===1?"monthly":null,price_period_label:i===1?"شهرياً":null,payment_method:null,payment_method_label:null,
    area_sqm:[420,135,210][i],floor:null,floors_count:null,bedrooms:[5,2,3][i],bathrooms:2,
    ownership_type:null,ownership_type_label:null,finishing:null,finishing_label:null,furnished:i===1,
    orientation:null,orientation_label:null,elevator:null,elevator_label:null,has_solar:false,solar_amps:null,
    has_water_well:false,has_mains_water:true,suitable_for_diaspora:true,is_featured:true,is_archived:false,
    cover:{large:photo,thumb:photo},images_count:1,views_count:0,created_at:null,published_at:null
  };
});
