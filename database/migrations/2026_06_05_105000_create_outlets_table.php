<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void {
        Schema::create('outlets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('shop_name');
            $table->string('mobile');
            $table->string('email')->nullable();
            $table->string('gst_number')->nullable();
            
            $table->string('address_line1')->nullable();
            $table->string('address_line2')->nullable();
            $table->string('city')->nullable();
            $table->string('state')->nullable();
            $table->string('zipcode')->nullable();
            $table->string('country')->nullable();
            $table->string('latitude')->nullable();
            $table->string('longitude')->nullable();
            
            $table->boolean('is_default')->default(false);
            $table->timestamps();
        });

        // Migrate existing user's shop details
        DB::table('users')->whereNotNull('shop_name')->where('shop_name', '!=', '')
            ->orderBy('id')->chunk(100, function ($users) {
                $outlets = [];
                $now = now();
                foreach ($users as $user) {
                    $outlets[] = [
                        'user_id' => $user->id,
                        'shop_name' => $user->shop_name,
                        'mobile' => $user->mobile ?? '',
                        'email' => $user->email,
                        'gst_number' => $user->gst_number,
                        'is_default' => true,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
                if (!empty($outlets)) {
                    DB::table('outlets')->insert($outlets);
                }
            });
    }

    public function down(): void {
        Schema::dropIfExists('outlets');
    }
};
