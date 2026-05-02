"""
Advanced Semantic Search Service for FreeAgentSkills.com

This service integrates with multiple LLM APIs to provide semantic search capabilities
for finding skills based on meaning rather than keyword matching.
"""

import os
import json
import random
from typing import List, Dict, Any, Optional
from openai import OpenAI
from dotenv import load_dotenv

# Load environment variables
load_dotenv()

class AdvancedSemanticSearchService:
    def __init__(self):
        """Initialize the semantic search service with multiple API configurations."""
        self.clients = {}
        self.models = {}
        
        # Initialize first client (Nemotron)
        api_key_1 = os.getenv("NVIDIA_API_KEY_1")
        if api_key_1:
            self.clients["nemotron"] = OpenAI(
                base_url=os.getenv("NVIDIA_BASE_URL", "https://integrate.api.nvidia.com/v1"),
                api_key=api_key_1
            )
            self.models["nemotron"] = os.getenv("DEFAULT_MODEL", "nvidia/nemotron-3-nano-30b-a3b")
        
        # Initialize second client (Kimi)
        api_key_2 = os.getenv("NVIDIA_API_KEY_2")
        if api_key_2:
            self.clients["kimi"] = OpenAI(
                base_url=os.getenv("NVIDIA_BASE_URL", "https://integrate.api.nvidia.com/v1"),
                api_key=api_key_2
            )
            self.models["kimi"] = os.getenv("SECONDARY_MODEL", "moonshotai/kimi-k2-instruct-0905")
    
    def search_skills(self, query: str, limit: int = 10, use_reasoning: bool = True) -> Dict[str, Any]:
        """
        Perform semantic search for skills based on user query using multiple models.
        
        Args:
            query: Natural language search query
            limit: Maximum number of results to return
            use_reasoning: Whether to use reasoning capabilities for more accurate results
            
        Returns:
            Dictionary containing search results and metadata
        """
        try:
            # Select a model based on availability and preference
            model_choice = self._select_best_model(use_reasoning)
            
            if not model_choice:
                return self.fallback_search(query, limit)
            
            client, model_name = model_choice
            
            # Prepare the system message to guide the LLM
            system_message = (
                "You are a semantic search assistant for AI skills. "
                "Given a user's query, identify the key concepts and suggest relevant skills "
                "that match the semantic meaning rather than just keyword matching. "
                "Respond with a list of relevant skill categories and functions. "
                "Only return the skill IDs that match the user's intent in the format: "
                "['skill_id_1', 'skill_id_2', ...]"
            )
            
            # Create the completion request based on model capabilities
            if "nemotron" in model_name.lower() and use_reasoning:
                # Use reasoning capabilities for Nemotron
                completion = client.chat.completions.create(
                    model=model_name,
                    messages=[
                        {"role": "system", "content": system_message},
                        {"role": "user", "content": query}
                    ],
                    temperature=0.3,
                    top_p=0.9,
                    max_tokens=512,
                    extra_body={
                        "reasoning_budget": 256, 
                        "chat_template_kwargs": {"enable_thinking": True}
                    },
                    stream=False
                )
            else:
                # Standard completion for other models
                completion = client.chat.completions.create(
                    model=model_name,
                    messages=[
                        {"role": "system", "content": system_message},
                        {"role": "user", "content": query}
                    ],
                    temperature=0.3,
                    top_p=0.9,
                    max_tokens=512,
                    stream=False
                )
            
            # Extract the response
            content = completion.choices[0].message.content.strip()
            
            # Process the response to extract relevant skill IDs
            relevant_skills = self.extract_skill_ids(content)
            
            # Retrieve the actual skill data
            skills = self.get_skills_by_ids(relevant_skills, limit)
            
            return {
                "success": True,
                "query": query,
                "results": skills,
                "semantic_match": True,
                "model_used": model_name,
                "total_results": len(skills),
                "reasoning_used": use_reasoning and "nemotron" in model_name.lower()
            }
            
        except Exception as e:
            # Log the error
            print(f"Semantic search error: {str(e)}")
            
            # Try with another model if available
            fallback_result = self._try_alternative_models(query, limit, use_reasoning)
            if fallback_result["success"]:
                return fallback_result
            
            # Fall back to traditional search
            return self.fallback_search(query, limit)
    
    def _select_best_model(self, use_reasoning: bool) -> Optional[tuple]:
        """Select the best available model based on requirements."""
        if use_reasoning and "nemotron" in self.models:
            return (self.clients["nemotron"], self.models["nemotron"])
        
        # If reasoning isn't required or nemotron isn't available, try other models
        for model_key in self.clients:
            return (self.clients[model_key], self.models[model_key])
        
        return None
    
    def _try_alternative_models(self, query: str, limit: int, use_reasoning: bool) -> Dict[str, Any]:
        """Try alternative models if the primary one fails."""
        for model_key, client in self.clients.items():
            try:
                model_name = self.models[model_key]
                
                system_message = (
                    "You are a semantic search assistant for AI skills. "
                    "Given a user's query, identify the key concepts and suggest relevant skills "
                    "that match the semantic meaning rather than just keyword matching. "
                    "Respond with a list of relevant skill categories and functions. "
                    "Only return the skill IDs that match the user's intent in the format: "
                    "['skill_id_1', 'skill_id_2', ...]"
                )
                
                completion = client.chat.completions.create(
                    model=model_name,
                    messages=[
                        {"role": "system", "content": system_message},
                        {"role": "user", "content": query}
                    ],
                    temperature=0.3,
                    top_p=0.9,
                    max_tokens=512,
                    stream=False
                )
                
                content = completion.choices[0].message.content.strip()
                relevant_skills = self.extract_skill_ids(content)
                skills = self.get_skills_by_ids(relevant_skills, limit)
                
                return {
                    "success": True,
                    "query": query,
                    "results": skills,
                    "semantic_match": True,
                    "model_used": model_name,
                    "total_results": len(skills),
                    "reasoning_used": False
                }
            except Exception as e:
                print(f"Alternative model {model_name} failed: {str(e)}")
                continue
        
        return {"success": False, "results": [], "error": "All models failed"}
    
    def extract_skill_ids(self, content: str) -> List[str]:
        """
        Extract skill IDs from LLM response.
        This is a simplified extraction - in practice, you'd want more robust parsing.
        """
        import re
        # Look for skill IDs in the response
        # This could be improved to handle various formats
        pattern = r"'([^']*)'|\"([^\"]*)\""
        matches = re.findall(pattern, content)
        
        # Extract non-empty matches
        skill_ids = []
        for match in matches:
            # Each match is a tuple, take the non-empty element
            skill_id = match[0] if match[0] else match[1]
            if skill_id.startswith('skill_'):
                skill_ids.append(skill_id)
        
        return list(set(skill_ids))  # Return unique IDs
    
    def get_skills_by_ids(self, skill_ids: List[str], limit: int) -> List[Dict]:
        """
        Retrieve skills by their IDs from the local data store.
        """
        if not skill_ids:
            return []
        
        skills = []
        skills_file = os.path.join(os.path.dirname(__file__), "..", "data", "skills.json")
        
        if not os.path.exists(skills_file):
            return []
        
        try:
            with open(skills_file, 'r', encoding='utf-8') as f:
                all_skills = json.load(f)
            
            # Filter skills by the identified IDs
            for skill in all_skills.get('skills', []):
                if isinstance(skill, dict) and skill.get('id') in skill_ids and len(skills) < limit:
                    skills.append(skill)
                    
        except Exception as e:
            print(f"Error reading skills file: {str(e)}")
            return []
        
        return skills
    
    def fallback_search(self, query: str, limit: int) -> Dict[str, Any]:
        """
        Fallback to traditional keyword search if semantic search fails.
        """
        try:
            skills_file = os.path.join(os.path.dirname(__file__), "..", "data", "skills.json")
            
            if not os.path.exists(skills_file):
                return {
                    "success": False,
                    "query": query,
                    "results": [],
                    "semantic_match": False,
                    "fallback_used": True,
                    "error": "Skills data file not found"
                }
            
            with open(skills_file, 'r', encoding='utf-8') as f:
                all_skills = json.load(f)
            
            query_lower = query.lower()
            results = []
            
            for skill in all_skills.get('skills', []):
                match = False
                
                # Check various fields for keyword match
                if isinstance(skill, dict):
                    name = skill.get('name', '').lower()
                    description = skill.get('description', '').lower()
                    tags = skill.get('tags', [])
                    categories = skill.get('categories', [])
                    
                    if query_lower in name or query_lower in description:
                        match = True
                    elif isinstance(tags, list):
                        for tag in tags:
                            if query_lower in str(tag).lower():
                                match = True
                                break
                    elif isinstance(categories, list):
                        for category in categories:
                            if query_lower in str(category).lower():
                                match = True
                                break
                
                if match and len(results) < limit:
                    results.append(skill)
            
            return {
                "success": True,
                "query": query,
                "results": results,
                "semantic_match": False,
                "fallback_used": True,
                "total_results": len(results)
            }
            
        except Exception as e:
            return {
                "success": False,
                "query": query,
                "results": [],
                "semantic_match": False,
                "fallback_used": True,
                "error": str(e)
            }
    
    def batch_search(self, queries: List[str], limit_per_query: int = 5) -> Dict[str, Any]:
        """
        Perform multiple semantic searches at once.
        """
        results = {}
        for query in queries:
            results[query] = self.search_skills(query, limit_per_query)
        
        return {
            "success": True,
            "batch_results": results,
            "total_queries": len(queries)
        }


# Example usage:
if __name__ == "__main__":
    # Initialize the service
    semantic_search = AdvancedSemanticSearchService()
    
    # Example search queries
    queries = [
        "Analyze social media data and generate reports",
        "Create visualizations from datasets",
        "Process natural language text"
    ]
    
    print("Performing semantic searches...\n")
    
    for query in queries:
        print(f"Query: '{query}'")
        results = semantic_search.search_skills(query, limit=3)
        
        print(f"  Success: {results['success']}")
        print(f"  Semantic match: {results.get('semantic_match', False)}")
        print(f"  Model used: {results.get('model_used', 'Unknown')}")
        print(f"  Reasoning used: {results.get('reasoning_used', False)}")
        print(f"  Total results: {results.get('total_results', 0)}")
        
        for i, skill in enumerate(results['results']):
            print(f"    {i+1}. {skill.get('name', 'Unnamed Skill')}")
            print(f"       Description: {skill.get('description', 'No description')}")
        print()
    
    # Test batch search
    print("Testing batch search...")
    batch_results = semantic_search.batch_search(queries[:2], limit_per_query=2)
    print(f"Batch search completed for {batch_results['total_queries']} queries")