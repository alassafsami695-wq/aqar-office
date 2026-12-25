<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('properties') || Schema::hasTable('users')) {
            throw new RuntimeException('Use a separate empty database for shared mode.');
        }
        Schema::create('users',function(Blueprint $t){
            $t->id();$t->string('name');$t->string('email')->unique();$t->string('password');
            $t->boolean('is_active')->default(true);$t->string('role')->default('agent');
            $t->boolean('platform_admin')->default(false);$t->text('mfa_secret')->nullable();$t->bigInteger('last_otp')->nullable();
            $t->timestamp('email_verified_at')->nullable();$t->rememberToken();$t->timestamps();
        });
        Schema::create('password_reset_tokens',function(Blueprint $t){
            $t->string('email')->primary();$t->string('token');$t->timestamp('created_at')->nullable();
        });
        Schema::create('plans',function(Blueprint $t){
            $t->ulid('id')->primary();$t->string('name')->unique();$t->integer('listings');$t->bigInteger('bytes');
            $t->integer('members');$t->integer('photos')->default(20);$t->boolean('active')->default(true);
        });
        Schema::create('offices',function(Blueprint $t){
            $t->ulid('id')->primary();$t->string('name');$t->string('slug')->unique();$t->string('country',2);
            $t->string('locale',2);$t->string('currency',3);$t->string('timezone')->default('UTC');
            $t->string('status')->default('draft');$t->json('enabled_modules');$t->foreignUlid('plan_id')->constrained();
            $t->timestamp('subscription_ends_at')->nullable();$t->bigInteger('version')->default(1);$t->timestamps();$t->softDeletes();
        });
        $office=fn(Blueprint $t)=>$t->foreignUlid('office_id')->constrained('offices');
        Schema::create('memberships',function(Blueprint $t)use($office){
            $office($t);$t->foreignId('user_id')->constrained();$t->string('role');$t->string('status')->default('active');$t->primary(['office_id','user_id']);
        });
        Schema::create('domain_records',function(Blueprint $t)use($office){
            $t->ulid('id')->primary();$office($t);$t->string('hostname')->unique();$t->string('kind');$t->string('status');$t->string('tls_status');
            $t->string('verification_token_hash')->nullable();$t->timestamp('expires_at')->nullable();$t->timestamp('verified_at')->nullable();
            $t->timestamp('last_checked_at')->nullable();$t->string('failure')->nullable();$t->boolean('is_primary')->default(false);
        });
        \Illuminate\Support\Facades\DB::statement('create unique index one_primary_domain on domain_records(office_id) where is_primary');
        Schema::create('office_settings',function(Blueprint $t)use($office){
            $office($t);$t->primary('office_id');$t->jsonb('settings');
        });
        Schema::create('office_theme_settings',function(Blueprint $t)use($office){
            $office($t);$t->primary('office_id');$t->string('theme_key');$t->jsonb('draft_config')->nullable();$t->jsonb('published_config');$t->integer('version')->default(1);
        });
        Schema::create('invitations',function(Blueprint $t)use($office){
            $t->ulid('id')->primary();$office($t);$t->string('email');$t->string('role');$t->string('token_hash')->unique();
            foreach(['expires_at','accepted_at','revoked_at'] as $field)$t->timestamp($field)->nullable();
        });
        Schema::create('audit_logs',function(Blueprint $t){
            $t->id();$t->foreignId('actor_user_id')->nullable()->constrained('users');$t->foreignUlid('office_id')->nullable()->constrained('offices');
            $t->string('action');$t->string('subject');$t->string('reason')->nullable();$t->timestamp('created_at');$t->index(['office_id','created_at']);
        });
        foreach(['countries','cities','property_types','vehicle_brands','vehicle_models','amenity_types'] as $table){
            Schema::create($table,function(Blueprint $t)use($table){
                $t->id();$t->string('name');$t->string('slug')->unique();
                if($table==='vehicle_models'){$t->foreignId('brand_id')->constrained('vehicle_brands');$t->unique(['brand_id','id']);}
                if($table==='cities')$t->foreignId('country_id')->constrained('countries');
            });
        }
        Schema::create('listings',function(Blueprint $t)use($office){
            $t->ulid('id')->primary();$office($t);
            foreach(['category','transaction_type','slug','reference_code','title','currency'] as $field)$t->string($field);
            $t->string('status')->default('draft');$t->text('description')->nullable();$t->text('summary')->nullable();
            $t->decimal('price',18,2)->nullable();$t->string('rental_period')->nullable();$t->foreignId('city_id')->nullable()->constrained('cities');
            $t->string('district')->nullable();$t->string('address')->nullable();
            $t->decimal('latitude',10,7)->nullable();$t->decimal('longitude',10,7)->nullable();
            foreach(['featured','price_on_request','negotiable','show_location'] as $key)$t->boolean($key)->default(false);
            $t->integer('sort_order')->default(0);
            foreach(['created_by','updated_by'] as $key)$t->foreignId($key)->constrained('users');
            $t->timestamps();$t->timestamp('published_at')->nullable();$t->softDeletes();
            foreach(['id','slug','reference_code'] as $key)$t->unique(['office_id',$key]);
            $t->index(['office_id','category','transaction_type','status','published_at'],'browse_index');
            $t->index(['office_id','city_id','status']);$t->index(['office_id','currency','price']);
        });
        $listing=function(Blueprint $t)use($office){
            $office($t);$t->ulid('listing_id');$t->foreign(['office_id','listing_id'])->references(['office_id','id'])->on('listings');
        };
        foreach(['property_details','vehicle_details','rental_details'] as $table){
            Schema::create($table,function(Blueprint $t)use($listing,$table){
                $listing($t);$t->primary('listing_id');$t->jsonb('attributes');
                if($table==='vehicle_details'){
                    $t->foreignId('brand_id')->nullable()->constrained('vehicle_brands');$t->unsignedBigInteger('model_id')->nullable();
                    $t->foreign(['brand_id','model_id'])->references(['brand_id','id'])->on('vehicle_models');
                    $t->integer('year')->nullable();$t->integer('mileage')->nullable();$t->index(['office_id','brand_id','model_id','year','mileage'],'vehicle_filter');
                }
                if($table==='property_details'){
                    $t->foreignId('property_type_id')->nullable()->constrained('property_types');$t->decimal('area_m2',14,2)->nullable();$t->integer('bedrooms')->nullable();
                    $t->index(['office_id','property_type_id','area_m2'],'property_filter');
                }
                if($table==='rental_details')$t->decimal('deposit',18,2)->nullable();
            });
        }
        Schema::create('listing_translations',function(Blueprint $t)use($listing){
            $listing($t);$t->string('locale',2);$t->json('content');$t->primary(['listing_id','locale']);
        });
        Schema::create('media_assets',function(Blueprint $t)use($office){
            $office($t);$t->ulid('id')->primary();$t->unique(['office_id','id']);$t->string('object_key')->unique();
            $t->string('mime');$t->bigInteger('bytes');$t->integer('width')->nullable();$t->integer('height')->nullable();
            $t->string('processing_status');$t->json('variants')->nullable();$t->timestamps();
        });
        Schema::create('listing_media',function(Blueprint $t)use($listing){
            $listing($t);$t->ulid('media_id');$t->integer('position');$t->boolean('is_cover');$t->string('alt_text')->nullable();
            $t->foreign(['office_id','media_id'])->references(['office_id','id'])->on('media_assets');
            $t->primary(['listing_id','media_id']);$t->unique(['office_id','listing_id','position']);
        });
        \Illuminate\Support\Facades\DB::statement('create unique index one_cover on listing_media(listing_id) where is_cover');
        Schema::create('pages',function(Blueprint $t)use($office){
            $t->ulid('id')->primary();$office($t);$t->string('slug');$t->string('locale');$t->string('title');
            $t->text('body');$t->string('status');$t->unique(['office_id','slug','locale']);
        });
        Schema::create('daily_stats',function(Blueprint $t)use($office){
            $office($t);$t->string('subject');$t->date('day');$t->string('event_type');$t->bigInteger('count')->default(0);
            $t->primary(['office_id','subject','day','event_type']);
        });
        Schema::create('failed_jobs',function(Blueprint $t){
            $t->id();$t->string('uuid')->unique();$t->text('connection');$t->text('queue');$t->longText('payload');$t->longText('exception');$t->timestamp('failed_at')->useCurrent();
        });
    }
};
