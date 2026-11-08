import "jsr:@supabase/functions-js/edge-runtime.d.ts";
import { createClient } from "npm:@supabase/supabase-js@2";

const corsHeaders = {
  "Access-Control-Allow-Origin": "*",
  "Access-Control-Allow-Headers": "authorization, x-client-info, apikey, content-type",
  "Access-Control-Allow-Methods": "POST, OPTIONS",
};

interface SurveyPayload {
  user_group?: string;
  age_range?: string;
  q1: number;
  q2: number;
  q3: number;
  q4: number;
  q5: number;
  q6: number;
  q7: number;
  q8: number;
  q9: number;
  q10: number;
}

Deno.serve(async (req: Request) => {
  if (req.method === "OPTIONS") {
    return new Response("ok", { headers: corsHeaders });
  }

  if (req.method !== "POST") {
    return new Response(JSON.stringify({ success: false, error: "Method not allowed. Use POST." }), {
      status: 405,
      headers: { ...corsHeaders, "Content-Type": "application/json" }
    });
  }

  try {
    const body: SurveyPayload = await req.json();

    const allowedGroups = ["mahasiswa", "ibu_rumah_tangga", "pekerja_umkm", "lansia_awam", "lainnya"];
    const userGroup = allowedGroups.includes(body.user_group ?? "") ? body.user_group! : "lainnya";
    const ageRange = typeof body.age_range === "string" ? body.age_range.slice(0, 20) : null;

    // Validate 10 questions
    const qValues: number[] = [
      Number(body.q1), Number(body.q2), Number(body.q3), Number(body.q4), Number(body.q5),
      Number(body.q6), Number(body.q7), Number(body.q8), Number(body.q9), Number(body.q10)
    ];

    for (let i = 0; i < 10; i++) {
      if (isNaN(qValues[i]) || qValues[i] < 1 || qValues[i] > 5) {
        return new Response(JSON.stringify({
          success: false,
          error: `Pertanyaan butir q${i + 1} wajib bernilai angka 1 sampai 5.`
        }), {
          status: 422,
          headers: { ...corsHeaders, "Content-Type": "application/json" }
        });
      }
    }

    // Standard SUS Calculation:
    // odd items (1, 3, 5, 7, 9): score - 1
    // even items (2, 4, 6, 8, 10): 5 - score
    const oddSum = (qValues[0] - 1) + (qValues[2] - 1) + (qValues[4] - 1) + (qValues[6] - 1) + (qValues[8] - 1);
    const evenSum = (5 - qValues[1]) + (5 - qValues[3]) + (5 - qValues[5]) + (5 - qValues[7]) + (5 - qValues[9]);
    const susScore = Math.round((oddSum + evenSum) * 2.5 * 100) / 100;

    let grade = "C";
    let adjective = "Cukup (Average)";
    if (susScore >= 85) {
      grade = "A+";
      adjective = "Sangat Baik (Best Imaginable)";
    } else if (susScore >= 80) {
      grade = "A";
      adjective = "Luar Biasa (Excellent)";
    } else if (susScore >= 70) {
      grade = "B";
      adjective = "Baik (Good)";
    } else if (susScore >= 68) {
      grade = "C";
      adjective = "Dapat Diterima (OK / Average)";
    } else if (susScore >= 50) {
      grade = "D";
      adjective = "Kurang (Poor)";
    } else {
      grade = "F";
      adjective = "Buruk (Awful)";
    }

    const supabaseUrl = Deno.env.get("SUPABASE_URL") ?? "";
    const supabaseKey = Deno.env.get("SUPABASE_SERVICE_ROLE_KEY") ?? Deno.env.get("SUPABASE_ANON_KEY") ?? "";
    const supabase = createClient(supabaseUrl, supabaseKey);

    const { data, error } = await supabase.from("sus_responses").insert({
      user_group: userGroup,
      age_range: ageRange,
      q1: qValues[0],
      q2: qValues[1],
      q3: qValues[2],
      q4: qValues[3],
      q5: qValues[4],
      q6: qValues[5],
      q7: qValues[6],
      q8: qValues[7],
      q9: qValues[8],
      q10: qValues[9],
      sus_score: susScore
    }).select("id, created_at").single();

    if (error) {
      throw error;
    }

    return new Response(JSON.stringify({
      success: true,
      data: {
        id: data.id,
        sus_score: susScore,
        grade,
        adjective,
        user_group: userGroup,
        created_at: data.created_at
      },
      message: "Respon survei SUS berhasil disimpan ke Supabase.",
      source: "Scam Gak? Serverless Edge Functions on Supabase"
    }), {
      status: 201,
      headers: { ...corsHeaders, "Content-Type": "application/json" }
    });
  } catch (err: unknown) {
    const errorMsg = err instanceof Error ? err.message : String(err);
    return new Response(JSON.stringify({ success: false, error: errorMsg }), {
      status: 500,
      headers: { ...corsHeaders, "Content-Type": "application/json" }
    });
  }
});
