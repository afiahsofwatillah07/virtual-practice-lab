<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Migrasi tambahan (non-destruktif) untuk melengkapi skema Virtual Practice Lab
     * tanpa menghapus atau mereset data yang sudah tersimpan.
     */
    public function up(): void
    {
        // 1. Lengkapi kolom profil pada users
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'grade_level')) {
                $table->string('grade_level', 30)->nullable()->after('role');
            }
            if (!Schema::hasColumn('users', 'nis')) {
                $table->string('nis', 30)->nullable()->after('grade_level');
            }
            if (!Schema::hasColumn('users', 'nip')) {
                $table->string('nip', 40)->nullable()->after('nis');
            }
            if (!Schema::hasColumn('users', 'specialty')) {
                $table->string('specialty', 120)->nullable()->after('nip');
            }
            if (!Schema::hasColumn('users', 'phone')) {
                $table->string('phone', 30)->nullable()->after('specialty');
            }
            if (!Schema::hasColumn('users', 'bio')) {
                $table->text('bio')->nullable()->after('phone');
            }
        });

        // 2. Lengkapi kolom akademik & token undangan pada class_rooms
        Schema::table('class_rooms', function (Blueprint $table) {
            if (!Schema::hasColumn('class_rooms', 'grade_level')) {
                $table->string('grade_level', 10)->default('X')->after('subject');
            }
            if (!Schema::hasColumn('class_rooms', 'major')) {
                $table->string('major', 120)->default('Rekayasa Perangkat Lunak')->after('grade_level');
            }
            if (!Schema::hasColumn('class_rooms', 'academic_year')) {
                $table->string('academic_year', 20)->default('2026/2027')->after('major');
            }
            if (!Schema::hasColumn('class_rooms', 'semester')) {
                $table->string('semester', 20)->default('Ganjil')->after('academic_year');
            }
            if (!Schema::hasColumn('class_rooms', 'invitation_token')) {
                $table->string('invitation_token', 64)->nullable()->unique()->after('class_code');
            }
        });

        // 3. Lengkapi kolom materi
        Schema::table('materials', function (Blueprint $table) {
            if (!Schema::hasColumn('materials', 'video_url')) {
                $table->string('video_url')->nullable()->after('file_path');
            }
            if (!Schema::hasColumn('materials', 'order_number')) {
                $table->unsignedInteger('order_number')->default(1)->after('video_url');
            }
            if (!Schema::hasColumn('materials', 'status')) {
                $table->string('status', 20)->default('published')->after('order_number');
            }
            if (!Schema::hasColumn('materials', 'duration')) {
                $table->string('duration', 40)->nullable()->after('status');
            }
            if (!Schema::hasColumn('materials', 'media_caption')) {
                $table->string('media_caption')->nullable()->after('duration');
            }
            if (!Schema::hasColumn('materials', 'original_filename')) {
                $table->string('original_filename')->nullable()->after('file_path');
            }
        });

        // 4. Lengkapi kolom tugas
        Schema::table('assignments', function (Blueprint $table) {
            if (!Schema::hasColumn('assignments', 'assignment_type')) {
                $table->string('assignment_type', 20)->default('practice')->after('instructions');
            }
            if (!Schema::hasColumn('assignments', 'practice_exercise_id')) {
                $table->string('practice_exercise_id', 30)->nullable()->after('assignment_type');
            }
            if (!Schema::hasColumn('assignments', 'status')) {
                $table->string('status', 20)->default('published')->after('max_score');
            }
        });

        // 5. Lengkapi kolom kode Virtual Lab & keterlambatan pada submissions
        Schema::table('submissions', function (Blueprint $table) {
            if (!Schema::hasColumn('submissions', 'html_code')) {
                $table->longText('html_code')->nullable()->after('answer');
            }
            if (!Schema::hasColumn('submissions', 'css_code')) {
                $table->longText('css_code')->nullable()->after('html_code');
            }
            if (!Schema::hasColumn('submissions', 'javascript_code')) {
                $table->longText('javascript_code')->nullable()->after('css_code');
            }
            if (!Schema::hasColumn('submissions', 'original_filename')) {
                $table->string('original_filename')->nullable()->after('file_path');
            }
            if (!Schema::hasColumn('submissions', 'is_late')) {
                $table->boolean('is_late')->default(false)->after('status');
            }
        });

        // 6. Tabel pendukung: progress baca materi siswa
        if (!Schema::hasTable('material_completions')) {
            Schema::create('material_completions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('material_id')->constrained('materials')->cascadeOnDelete();
                $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
                $table->timestamp('completed_at')->useCurrent();
                $table->timestamps();

                $table->unique(['material_id', 'student_id']);
            });
        }

        // 7. Tabel pendukung: riwayat perubahan nilai
        if (!Schema::hasTable('grade_histories')) {
            Schema::create('grade_histories', function (Blueprint $table) {
                $table->id();
                $table->foreignId('grade_id')->constrained('grades')->cascadeOnDelete();
                $table->foreignId('submission_id')->constrained('submissions')->cascadeOnDelete();
                $table->foreignId('teacher_id')->constrained('users')->cascadeOnDelete();
                $table->decimal('score', 5, 2);
                $table->text('feedback')->nullable();
                $table->timestamps();
            });
        }

        // 8. Tabel pendukung: pengumuman kelas
        if (!Schema::hasTable('class_announcements')) {
            Schema::create('class_announcements', function (Blueprint $table) {
                $table->id();
                $table->foreignId('class_room_id')->constrained('class_rooms')->cascadeOnDelete();
                $table->foreignId('teacher_id')->constrained('users')->cascadeOnDelete();
                $table->string('title');
                $table->text('message');
                $table->timestamps();
            });
        }

        // 9. Tabel pendukung: draft pekerjaan siswa (server-side)
        if (!Schema::hasTable('assignment_drafts')) {
            Schema::create('assignment_drafts', function (Blueprint $table) {
                $table->id();
                $table->foreignId('assignment_id')->constrained('assignments')->cascadeOnDelete();
                $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
                $table->longText('content')->nullable();
                $table->longText('html_code')->nullable();
                $table->longText('css_code')->nullable();
                $table->longText('javascript_code')->nullable();
                $table->timestamps();

                $table->unique(['assignment_id', 'student_id']);
            });
        }

        // 10. Tabel pendukung: log aktivitas kelas/pembelajaran
        if (!Schema::hasTable('activity_logs')) {
            Schema::create('activity_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('class_room_id')->nullable()->constrained('class_rooms')->cascadeOnDelete();
                $table->string('action', 60);
                $table->string('description');
                $table->string('meta')->nullable();
                $table->timestamps();

                $table->index(['class_room_id', 'created_at']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
        Schema::dropIfExists('assignment_drafts');
        Schema::dropIfExists('class_announcements');
        Schema::dropIfExists('grade_histories');
        Schema::dropIfExists('material_completions');

        Schema::table('submissions', function (Blueprint $table) {
            $cols = array_filter(['html_code', 'css_code', 'javascript_code', 'original_filename', 'is_late'], fn ($c) => Schema::hasColumn('submissions', $c));
            if ($cols) $table->dropColumn($cols);
        });

        Schema::table('assignments', function (Blueprint $table) {
            $cols = array_filter(['assignment_type', 'practice_exercise_id', 'status'], fn ($c) => Schema::hasColumn('assignments', $c));
            if ($cols) $table->dropColumn($cols);
        });

        Schema::table('materials', function (Blueprint $table) {
            $cols = array_filter(['video_url', 'order_number', 'status', 'duration', 'media_caption', 'original_filename'], fn ($c) => Schema::hasColumn('materials', $c));
            if ($cols) $table->dropColumn($cols);
        });

        Schema::table('class_rooms', function (Blueprint $table) {
            if (Schema::hasColumn('class_rooms', 'invitation_token')) {
                $table->dropUnique(['invitation_token']);
                $table->dropColumn('invitation_token');
            }
            $cols = array_filter(['grade_level', 'major', 'academic_year', 'semester'], fn ($c) => Schema::hasColumn('class_rooms', $c));
            if ($cols) $table->dropColumn($cols);
        });

        Schema::table('users', function (Blueprint $table) {
            $cols = array_filter(['grade_level', 'nis', 'nip', 'specialty', 'phone', 'bio'], fn ($c) => Schema::hasColumn('users', $c));
            if ($cols) $table->dropColumn($cols);
        });
    }
};
