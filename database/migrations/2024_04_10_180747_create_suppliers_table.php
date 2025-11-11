<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();
            $table->string('codigo_proveedor')->unique();
            $table->string('nombre_razon_social');
            $table->string('rfc_identificacion_fiscal')->unique();
            $table->string('tipo_proveedor');
            $table->string('telefono_principal');
            $table->string('correo_electronico')->unique();
            $table->string('persona_contacto');
            $table->string('telefono_secundario')->nullable();
            $table->string('correo_secundario')->nullable();
            $table->text('informacion_comercial')->nullable();
            $table->string('horarios_atencion');
            $table->string('cuenta_bancaria');
            $table->string('metodos_pago');
            $table->integer('plazos_credito');
            $table->text('direccion');
            $table->string('archivo_adjunto_csf')->nullable();
            $table->string('opinion_cumplimiento')->nullable();
            $table->date('fecha_vigencia_csf')->nullable();
            $table->date('fecha_vigencia_opinion')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('suppliers');
    }
};