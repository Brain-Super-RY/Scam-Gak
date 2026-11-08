import "jsr:@supabase/functions-js/edge-runtime.d.ts";
import { createClient } from "npm:@supabase/supabase-js@2";

const corsHeaders = {
  "Access-Control-Allow-Origin": "*",
  "Access-Control-Allow-Headers": "authorization, x-client-info, apikey, content-type",
  "Access-Control-Allow-Methods": "GET, OPTIONS",
};

Deno.serve(async (req: Request) => {
  if (req.method === "OPTIONS") {
    return new Response("ok", { headers: corsHeaders });
  }

  try {
    const supabaseUrl = Deno.env.get("SUPABASE_URL") ?? "";
    const supabaseKey = Deno.env.get("SUPABASE_SERVICE_ROLE_KEY") ?? Deno.env.get("SUPABASE_ANON_KEY") ?? "";
    const supabase = createClient(supabaseUrl, supabaseKey);

    // Run parallel counts for fast response
    const [
      checksRes,
      highRiskRes,
      rulesRes,
      susRes,
      datasetRes
    ] = await Promise.all([
      supabase.from("checks").select("id", { count: "exact", head: true }),
      supabase.from("checks").select("id", { count: "exact", head: true }).eq("level", "high"),
      supabase.from("red_flags").select("id", { count: "exact", head: true }).eq("is_active", 1),
      supabase.from("sus_responses").select("sus_score"),
      supabase.from("dataset_samples").select("id", { count: "exact", head: true })
    ]);

    const totalChecks = checksRes.count ?? 0;
    const highRiskChecks = highRiskRes.count ?? 0;
    const totalRules = rulesRes.count ?? 0;
    const totalDataset = datasetRes.count ?? 0;

    let avgSusScore = 0;
    let totalSus = 0;
    if (susRes.data && susRes.data.length > 0) {
      totalSus = susRes.data.length;
      const sum = susRes.data.reduce((acc: number, row: { sus_score: number | string }) => acc + Number(row.sus_score), 0);
      avgSusScore = Math.round((sum / totalSus) * 100) / 100;
    }

    const scamRate = totalChecks > 0 ? Math.round((highRiskChecks / totalChecks) * 1000) / 10 : 0;

    const data = {
      success: true,
      data: {
        total_checks: totalChecks,
        scam_detected: highRiskChecks,
        scam_rate_percent: scamRate,
        avg_sus_score: avgSusScore,
        total_sus_responses: totalSus,
        active_rules: totalRules,
        dataset_samples: totalDataset,
        server_timestamp: new Date().toISOString()
      },
      source: "Scam Gak? Serverless Edge Functions on Supabase"
    };

    return new Response(JSON.stringify(data), {
      headers: {
        ...corsHeaders,
        "Content-Type": "application/json",
        "Cache-Control": "public, max-age=30"
      }
    });
  } catch (err: unknown) {
    const errorMsg = err instanceof Error ? err.message : String(err);
    return new Response(JSON.stringify({ success: false, error: errorMsg }), {
      status: 500,
      headers: {
        ...corsHeaders,
        "Content-Type": "application/json"
      }
    });
  }
});
