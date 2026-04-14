import { apiRequestSafe, isJsonRecord, toArray, unwrapData } from "@/lib/api";

type JsonRecord = Record<string, unknown>;

export type ProgramItem = {
	id: string;
	title: string;
	description: string;
	tags: string[];
	intensity: string;
	duration: string;
	schedule: string;
	trainer: string;
};

export type TrainerItem = {
	id: string;
	name: string;
	role: string;
	bio: string;
	specialties: string[];
	experience: string;
	rating: string;
	initials: string;
};

export type PricingFeature = {
	text: string;
	included: boolean;
};

export type PricingPlan = {
	id: string;
	name: string;
	price: string;
	period: string;
	description: string;
	highlight: boolean;
	badge?: string;
	features: PricingFeature[];
};

export type FaqItem = {
	id: string;
	q: string;
	a: string;
};

export type TestimonialItem = {
	id: string;
	quote: string;
	name: string;
	role: string;
	program: string;
	initials: string;
};

export type StatItem = {
	id: string;
	number: string;
	label: string;
	sub: string;
};

function pickString(obj: JsonRecord, keys: string[], fallback = ""): string {
	for (const key of keys) {
		const value = obj[key];
		if (typeof value === "string" && value.trim()) {
			return value;
		}
		if (typeof value === "number") {
			return String(value);
		}
	}

	return fallback;
}

function pickBoolean(obj: JsonRecord, keys: string[], fallback = false): boolean {
	for (const key of keys) {
		const value = obj[key];
		if (typeof value === "boolean") {
			return value;
		}
		if (typeof value === "number") {
			return value === 1;
		}
		if (typeof value === "string") {
			if (value.toLowerCase() === "true") {
				return true;
			}
			if (value.toLowerCase() === "false") {
				return false;
			}
		}
	}

	return fallback;
}

function toTags(value: unknown): string[] {
	if (Array.isArray(value)) {
		return value.filter((item): item is string => typeof item === "string" && item.trim().length > 0);
	}

	if (typeof value === "string") {
		return value
			.split(",")
			.map((tag) => tag.trim())
			.filter(Boolean);
	}

	return [];
}

function toLabelList(value: unknown): string[] {
	if (Array.isArray(value)) {
		return value
			.map((item) => {
				if (typeof item === "string") {
					return item.trim();
				}

				if (isJsonRecord(item)) {
					return pickString(item, ["name", "title", "label", "program", "specialty"]);
				}

				return "";
			})
			.filter(Boolean);
	}

	if (typeof value === "string") {
		return value
			.split(",")
			.map((chunk) => chunk.trim())
			.filter(Boolean);
	}

	return [];
}

function uniqueList(values: string[]): string[] {
	const seen = new Set<string>();
	const result: string[] = [];

	for (const value of values) {
		const normalized = value.trim();
		if (!normalized) {
			continue;
		}

		const key = normalized.toLowerCase();
		if (seen.has(key)) {
			continue;
		}

		seen.add(key);
		result.push(normalized);
	}

	return result;
}

function levelLabelFromId(value: number): string {
	const mapping: Record<number, string> = {
		1: "Beginner",
		2: "Intermediate",
		3: "Advanced",
	};

	return mapping[value] ?? `Level ${value}`;
}

function levelFromUnknown(value: unknown): string {
	if (typeof value === "string" && value.trim()) {
		return value;
	}

	if (typeof value === "number" && Number.isFinite(value) && value > 0) {
		return levelLabelFromId(value);
	}

	if (!isJsonRecord(value)) {
		return "";
	}

	const label = pickString(value, ["name", "title", "label", "level"]);
	if (label) {
		return label;
	}

	const idValue = value.id;
	if (typeof idValue === "number" && Number.isFinite(idValue) && idValue > 0) {
		return levelLabelFromId(idValue);
	}

	return "";
}

function pickProgramLevel(entry: JsonRecord): string {
	const directLevel = pickString(entry, ["intensity", "level_name", "difficulty", "training_level"]);
	if (directLevel) {
		return directLevel;
	}

	const nestedLevel =
		levelFromUnknown(entry.level) ||
		levelFromUnknown(entry.difficulty_level) ||
		levelFromUnknown(entry.program_level);

	if (nestedLevel) {
		return nestedLevel;
	}

	const idLevel =
		levelFromUnknown(entry.level_id) ||
		levelFromUnknown(entry.intensity_id) ||
		levelFromUnknown(entry.program_level_id);

	return idLevel || "All Levels";
}

function resolveProgramTags(entry: JsonRecord, level: string): string[] {
	const rawTags = uniqueList([
		...toTags(entry.tags ?? entry.tag_list ?? entry.program_tags),
		...toLabelList(
			entry.tags ??
				entry.tag_list ??
				entry.program_tags ??
				entry.focus_areas ??
				entry.categories ??
				entry.category_names ??
				entry.labels,
		),
	]);

	if (rawTags.length > 0) {
		return uniqueList(rawTags).slice(0, 6);
	}

	const fallbackTags: string[] = [];
	if (level) {
		fallbackTags.push(level);
	}

	const duration = pickString(entry, ["duration", "duration_text"]);
	if (duration) {
		fallbackTags.push(duration);
	}

	if (pickString(entry, ["schedule", "days", "schedule_text"])) {
		fallbackTags.push("Scheduled");
	}

	if (pickString(entry, ["trainer", "trainer_name", "coach"])) {
		fallbackTags.push("Coach Led");
	}

	return uniqueList(fallbackTags).slice(0, 4);
}

function initialsFromName(name: string): string {
	if (!name.trim()) {
		return "GF";
	}

	const parts = name
		.split(" ")
		.map((chunk) => chunk.trim())
		.filter(Boolean)
		.slice(0, 2);

	return parts.map((part) => part[0]?.toUpperCase() ?? "").join("") || "GF";
}

const fallbackPrograms: ProgramItem[] = [
	{
		id: "1",
		title: "Strength & Power",
		description: "Heavy compound lifts and progressive overload to build serious strength.",
		tags: ["Barbell", "Powerlifting", "Hypertrophy"],
		intensity: "Advanced",
		duration: "60 min",
		schedule: "Mon / Wed / Fri",
		trainer: "GymFlow Team",
	},
	{
		id: "2",
		title: "HIIT & Conditioning",
		description: "High-intensity training to improve endurance and torch fat efficiently.",
		tags: ["Cardio", "Conditioning", "Fat Burn"],
		intensity: "All Levels",
		duration: "45 min",
		schedule: "Tue / Thu / Sat",
		trainer: "GymFlow Team",
	},
	{
		id: "3",
		title: "Body Transformation",
		description: "Structured coaching that combines training consistency with nutrition guidance.",
		tags: ["Nutrition", "Cardio", "Weights"],
		intensity: "Beginner",
		duration: "55 min",
		schedule: "Mon / Wed / Fri",
		trainer: "GymFlow Team",
	},
];

const fallbackTrainers: TrainerItem[] = [
	{
		id: "1",
		name: "Aarav Khatri",
		role: "Strength Coach",
		bio: "Focuses on progressive strength blocks and movement quality for long-term performance.",
		specialties: ["Strength", "Powerlifting", "Mobility"],
		experience: "8 years",
		rating: "4.9",
		initials: "AK",
	},
	{
		id: "2",
		name: "Maya Rai",
		role: "Conditioning Coach",
		bio: "Designs high-energy conditioning sessions that improve stamina without sacrificing form.",
		specialties: ["HIIT", "Conditioning", "Fat Loss"],
		experience: "6 years",
		rating: "4.8",
		initials: "MR",
	},
	{
		id: "3",
		name: "Rohan Shrestha",
		role: "Body Transformation Coach",
		bio: "Blends resistance training and recovery planning for sustainable body recomposition.",
		specialties: ["Hypertrophy", "Nutrition", "Lifestyle"],
		experience: "7 years",
		rating: "4.9",
		initials: "RS",
	},
];

const fallbackPlans: PricingPlan[] = [
	{
		id: "1",
		name: "Monthly",
		price: "4500",
		period: "per month",
		description: "Full access, no long-term commitment.",
		highlight: false,
		features: [
			{ text: "Unlimited gym access", included: true },
			{ text: "Locker room & showers", included: true },
			{ text: "Group classes", included: true },
		],
	},
	{
		id: "2",
		name: "6-Month",
		price: "3800",
		period: "per month",
		description: "Commit longer and save more.",
		highlight: true,
		badge: "Most Popular",
		features: [
			{ text: "Unlimited gym access", included: true },
			{ text: "Group classes (unlimited)", included: true },
			{ text: "Fitness assessment", included: true },
		],
	},
];

const fallbackFaqs: FaqItem[] = [
	{
		id: "1",
		q: "What are your opening hours?",
		a: "GymFlow is open daily from 5:00 AM to 11:00 PM.",
	},
	{
		id: "2",
		q: "Can I change my membership plan later?",
		a: "Yes. You can upgrade at any time from your member dashboard.",
	},
];

const fallbackTestimonials: TestimonialItem[] = [
	{
		id: "1",
		quote: "Great facilities, strong coaching, and an atmosphere that keeps me consistent.",
		name: "GymFlow Member",
		role: "Member",
		program: "General Fitness",
		initials: "GM",
	},
	{
		id: "2",
		quote: "The class variety and support made training part of my routine.",
		name: "GymFlow Member",
		role: "Member",
		program: "HIIT & Conditioning",
		initials: "GM",
	},
];

const fallbackStats: StatItem[] = [
	{ id: "1", number: "300+", label: "Active Members", sub: "and growing every month" },
	{ id: "2", number: "5", label: "Years Operating", sub: "trusted by the community" },
	{ id: "3", number: "98%", label: "Retention", sub: "members keep coming back" },
	];

function normalizePrograms(raw: unknown): ProgramItem[] {
	return toArray<unknown>(unwrapData(raw, []))
		.map((entry, index) => {
			if (!isJsonRecord(entry)) {
				return null;
			}

			const id = pickString(entry, ["id", "uuid"], String(index + 1));
			const title = pickString(entry, ["title", "name"], "Program");
			const description = pickString(entry, ["description", "summary"], "");
			const intensity = pickProgramLevel(entry);
			const tags = resolveProgramTags(entry, intensity);
			const duration = pickString(entry, ["duration", "duration_text"]);
			const schedule = pickString(entry, ["schedule", "days", "schedule_text"]);
			const trainer = pickString(entry, ["trainer", "trainer_name", "coach"]);

			return {
				id,
				title,
				description,
				tags,
				intensity,
				duration,
				schedule,
				trainer,
			};
		})
		.filter((entry) => entry !== null) as ProgramItem[];
}

function normalizeTrainers(raw: unknown): TrainerItem[] {
	const payload = unwrapData(raw, [] as unknown);
	const records = Array.isArray(payload)
		? payload
		: isJsonRecord(payload)
			? toArray<unknown>(payload.trainers ?? payload.items ?? payload.results ?? payload.coaches)
			: [];

	return records
		.map((entry, index) => {
			if (!isJsonRecord(entry)) {
				return null;
			}

			const name = pickString(entry, ["name", "full_name", "trainer_name"], "GymFlow Coach");
			const rawExperience = pickString(entry, ["experience", "experience_years", "years_experience"]);
			const experience = /^\d+$/.test(rawExperience) ? `${rawExperience} years` : rawExperience || "5+ years";
			const specialties = toLabelList(
				entry.specialties ?? entry.specialty ?? entry.focus_areas ?? entry.programs ?? entry.skills,
			);

			return {
				id: pickString(entry, ["id", "uuid"], String(index + 1)),
				name,
				role: pickString(entry, ["role", "title", "position"], "Coach"),
				bio: pickString(
					entry,
					["bio", "description", "about"],
					"Dedicated GymFlow trainer focused on measurable progress and proper technique.",
				),
				specialties,
				experience,
				rating: pickString(entry, ["rating", "average_rating", "avg_rating"], "4.9"),
				initials: pickString(entry, ["initials"], initialsFromName(name)),
			};
		})
		.filter((entry) => entry !== null) as TrainerItem[];
}

function normalizePlans(raw: unknown): PricingPlan[] {
	return toArray<unknown>(unwrapData(raw, []))
		.map((entry, index) => {
			if (!isJsonRecord(entry)) {
				return null;
			}

			const featuresRaw = toArray<unknown>(entry.features ?? entry.benefits ?? entry.feature_list);
			const features = featuresRaw
				.map((feature) => {
					if (typeof feature === "string") {
						return { text: feature, included: true };
					}
					if (!isJsonRecord(feature)) {
						return null;
					}
					return {
						text: pickString(feature, ["text", "name", "label"]),
						included: pickBoolean(feature, ["included", "is_included"], true),
					};
				})
				.filter((feature): feature is PricingFeature => Boolean(feature?.text));

			return {
				id: pickString(entry, ["id", "uuid"], String(index + 1)),
				name: pickString(entry, ["name", "title"], "Plan"),
				price: pickString(entry, ["price", "amount", "monthly_price"], "0"),
				period: pickString(entry, ["period", "billing_cycle"], "per month"),
				description: pickString(entry, ["description", "summary"], ""),
				highlight: pickBoolean(entry, ["highlight", "is_popular", "featured"], false),
				badge: pickString(entry, ["badge", "label"]),
				features,
			};
		})
		.filter((entry) => entry !== null) as PricingPlan[];
}

function normalizeFaqs(raw: unknown): FaqItem[] {
	return toArray<unknown>(unwrapData(raw, []))
		.map((entry, index) => {
			if (!isJsonRecord(entry)) {
				return null;
			}

			const q = pickString(entry, ["question", "q", "title"], "Question");
			const a = pickString(entry, ["answer", "a", "content"], "");

			return {
				id: pickString(entry, ["id", "uuid"], String(index + 1)),
				q,
				a,
			};
		})
		.filter((entry) => entry !== null) as FaqItem[];
}

function normalizeTestimonials(raw: unknown): TestimonialItem[] {
	return toArray<unknown>(unwrapData(raw, []))
		.map((entry, index) => {
			if (!isJsonRecord(entry)) {
				return null;
			}

			const name = pickString(entry, ["name", "author", "author_name"], "GymFlow Member");
			return {
				id: pickString(entry, ["id", "uuid"], String(index + 1)),
				quote: pickString(entry, ["quote", "content", "message", "testimonial"], "Great experience at GymFlow."),
				name,
				role: pickString(entry, ["role", "subtitle"], "Member"),
				program: pickString(entry, ["program", "program_name"], "General Fitness"),
				initials: pickString(entry, ["initials"], initialsFromName(name)),
			};
		})
		.filter((entry) => entry !== null) as TestimonialItem[];
}

function normalizeStats(raw: unknown): StatItem[] {
	if (Array.isArray(unwrapData(raw, []))) {
		return toArray<unknown>(unwrapData(raw, []))
			.map((entry, index) => {
				if (!isJsonRecord(entry)) {
					return null;
				}

				return {
					id: pickString(entry, ["id", "uuid"], String(index + 1)),
					number: pickString(entry, ["number", "value", "count"], "0"),
					label: pickString(entry, ["label", "title", "name"], "Metric"),
					sub: pickString(entry, ["sub", "subtitle", "description"], ""),
				};
			})
			.filter((entry) => entry !== null) as StatItem[];
	}

	const payload = unwrapData(raw, {} as JsonRecord);
	if (!isJsonRecord(payload)) {
		return [];
	}

	const mapped: StatItem[] = [
		{
			id: "1",
			number: pickString(payload, ["active_members", "members", "total_members"], "0"),
			label: "Active Members",
			sub: "and growing every month",
		},
		{
			id: "2",
			number: pickString(payload, ["years", "years_operating", "years_open"], "0"),
			label: "Years Operating",
			sub: "trusted by the community",
		},
		{
			id: "3",
			number: pickString(payload, ["retention", "retention_rate"], "0"),
			label: "Retention",
			sub: "members keep coming back",
		},
	].filter((entry) => entry.number !== "0");

	return mapped;
}

export async function getPrograms(): Promise<ProgramItem[]> {
	const payload = await apiRequestSafe<unknown>("/programs", fallbackPrograms);
	const programs = normalizePrograms(payload);
	return programs.length ? programs : fallbackPrograms;
}

export async function getTrainers(): Promise<TrainerItem[]> {
	const primaryPayload = await apiRequestSafe<unknown>("/trainers", []);
	const primary = normalizeTrainers(primaryPayload);
	if (primary.length) {
		return primary;
	}

	const secondaryPayload = await apiRequestSafe<unknown>("/coaches", []);
	const secondary = normalizeTrainers(secondaryPayload);
	return secondary.length ? secondary : fallbackTrainers;
}

export async function getPricingPlans(): Promise<PricingPlan[]> {
	const payload = await apiRequestSafe<unknown>("/pricing/plans", fallbackPlans);
	const plans = normalizePlans(payload);
	return plans.length ? plans : fallbackPlans;
}

export async function getFaqs(): Promise<FaqItem[]> {
	const payload = await apiRequestSafe<unknown>("/faqs", fallbackFaqs);
	const faqs = normalizeFaqs(payload);
	return faqs.length ? faqs : fallbackFaqs;
}

export async function getTestimonials(): Promise<TestimonialItem[]> {
	const payload = await apiRequestSafe<unknown>("/testimonials", fallbackTestimonials);
	const testimonials = normalizeTestimonials(payload);
	return testimonials.length ? testimonials : fallbackTestimonials;
}

export async function getStats(): Promise<StatItem[]> {
	const payload = await apiRequestSafe<unknown>("/stats", fallbackStats);
	const stats = normalizeStats(payload);
	return stats.length ? stats : fallbackStats;
}
